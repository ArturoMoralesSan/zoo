<?php

namespace Tests\Feature\Api;

use App\Enums\SocialProvider;
use App\Models\Level;
use App\Models\User;
use App\Services\Auth\SocialAppCodes;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\Concerns\FakesSocialTokens;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Login de la app por el navegador: /auth/{provider}/app, el callback que vuelve a
 * zooapp://social-auth y POST /api/auth/exchange con PKCE.
 */
class SocialAppLoginTest extends TestCase
{
    use FakesSocialTokens;
    use RefreshesInMemoryDatabase;

    private const VERIFIER = 'verificador-de-prueba-con-mas-de-43-caracteres-0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        Level::create(['name' => 'Bronce', 'min_points' => 0, 'max_points' => 499]);
        Role::findOrCreate('visitor');

        config([
            'services.google.client_id' => 'web-client-id',
            'services.google.client_secret' => 'web-secret',
            'app.mobile_social_login_url' => 'zooapp://social-auth',
        ]);
    }

    /**
     * Recorre el navegador y devuelve los parámetros con que vuelve a la app.
     *
     * @param  array<string, mixed>  $claims
     * @return array<string, string>
     */
    private function browserFlow(array $claims = [], ?string $challenge = null): array
    {
        $location = (string) $this->get(route('auth.social.app', [
            'provider' => 'google',
            'code_challenge' => $challenge ?? SocialAppCodes::challengeFor(self::VERIFIER),
        ]))->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->fakeSocialJwks([
            SocialProvider::Google->tokenUrl() => Http::response([
                'id_token' => $this->socialIdToken(SocialProvider::Google, [
                    'aud' => 'web-client-id',
                    'nonce' => $query['nonce'],
                    ...$claims,
                ]),
            ]),
        ]);

        $back = (string) $this->get(route('auth.social.callback', [
            'provider' => 'google',
            'state' => $query['state'],
            'code' => 'google-code',
        ]))->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('zooapp://social-auth?', $back);
        parse_str((string) parse_url($back, PHP_URL_QUERY), $params);

        /** @var array<string, string> $params */
        return $params;
    }

    public function test_providers_tells_the_app_which_buttons_to_show(): void
    {
        $this->getJson(route('api.auth.providers'))
            ->assertOk()
            ->assertExactJson(['success' => true, 'data' => ['google' => true, 'apple' => false]]);
    }

    public function test_app_flow_needs_a_valid_challenge_and_a_configured_provider(): void
    {
        $this->get(route('auth.social.app', ['provider' => 'google']))->assertStatus(400);
        $this->get(route('auth.social.app', ['provider' => 'google', 'code_challenge' => 'corto']))->assertStatus(400);
        $this->get(route('auth.social.app', [
            'provider' => 'apple',
            'code_challenge' => SocialAppCodes::challengeFor(self::VERIFIER),
        ]))->assertNotFound();
    }

    public function test_existing_account_gets_a_token_and_the_code_is_single_use(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $params = $this->browserFlow();

        $this->assertArrayHasKey('code', $params);
        $this->assertGuest();

        $this->postJson(route('api.auth.exchange'), ['code' => $params['code'], 'code_verifier' => self::VERIFIER])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('created', false)
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider_user_id' => 'sub-123']);

        $this->postJson(route('api.auth.exchange'), ['code' => $params['code'], 'code_verifier' => self::VERIFIER])
            ->assertUnauthorized()
            ->assertJsonPath('data.reason', 'code_expired');
    }

    public function test_a_stolen_code_without_the_verifier_is_useless_and_gets_burned(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $params = $this->browserFlow();

        $this->postJson(route('api.auth.exchange'), [
            'code' => $params['code'],
            'code_verifier' => str_repeat('x', 43),
        ])->assertUnauthorized()->assertJsonPath('data.reason', 'code_expired');

        // Ni siquiera la app legítima puede usarlo después.
        $this->postJson(route('api.auth.exchange'), ['code' => $params['code'], 'code_verifier' => self::VERIFIER])
            ->assertUnauthorized();
    }

    public function test_new_visitor_confirms_age_and_reuses_the_same_code(): void
    {
        $params = $this->browserFlow();

        $this->postJson(route('api.auth.exchange'), ['code' => $params['code'], 'code_verifier' => self::VERIFIER])
            ->assertStatus(422)
            ->assertJsonPath('data.reason', 'age_confirmation_required');

        $this->assertDatabaseCount('users', 0);

        $this->postJson(route('api.auth.exchange'), [
            'code' => $params['code'],
            'code_verifier' => self::VERIFIER,
            'age_confirmed' => true,
            'marketing_consent' => true,
            'address' => 'Av. 20 de Noviembre 100',
            'postal_code' => '34000',
        ])->assertCreated()->assertJsonPath('created', true)->assertJsonPath('user.has_password', false);

        $user = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('visitor'));
        $this->assertNotNull($user->marketing_consent_at);
        $this->assertSame('34000', $user->profile?->postal_code);
    }

    public function test_errors_and_cancellations_go_back_to_the_app_with_a_reason(): void
    {
        $this->assertSame(['error' => 'email_required'], $this->browserFlow(['email_verified' => false]));

        $location = (string) $this->get(route('auth.social.app', [
            'provider' => 'google',
            'code_challenge' => SocialAppCodes::challengeFor(self::VERIFIER),
        ]))->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->get(route('auth.social.callback', ['provider' => 'google', 'state' => $query['state'], 'error' => 'access_denied']))
            ->assertRedirect('zooapp://social-auth?error=cancelled');
    }

    public function test_panel_staff_signed_in_on_the_phone_browser_can_still_use_the_app_flow(): void
    {
        $staff = User::factory()->staff()->create(['email' => 'ana@example.com']);
        $this->actingAs($staff);

        $params = $this->browserFlow();

        $this->assertArrayHasKey('code', $params);
    }
}
