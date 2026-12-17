<?php

namespace Tests\Feature\Auth;

use App\Enums\SocialProvider;
use App\Models\User;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Features;
use Spatie\Permission\Models\Role;
use Tests\Concerns\FakesSocialTokens;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Panel: /auth/{google|apple}/redirect y /callback. Solo entra el personal que
 * ya tiene cuenta; nunca se crean cuentas desde aquí.
 */
class SocialLoginTest extends TestCase
{
    use FakesSocialTokens;
    use RefreshesInMemoryDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'web-client-id',
            'services.google.client_secret' => 'web-secret',
        ]);
    }

    /**
     * Inicia el flujo y devuelve el state y el nonce que se mandaron al proveedor.
     *
     * @return array{state: string, nonce: string}
     */
    private function startFlow(SocialProvider $provider): array
    {
        $location = $this->get(route('auth.social.redirect', $provider->value))
            ->assertRedirect()
            ->headers->get('Location');

        $this->assertStringStartsWith($provider->authorizeUrl(), (string) $location);
        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

        return ['state' => (string) $query['state'], 'nonce' => (string) $query['nonce']];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function fakeTokenEndpoint(SocialProvider $provider, array $claims): void
    {
        $this->fakeSocialJwks([
            $provider->tokenUrl() => Http::response([
                'id_token' => $this->socialIdToken($provider, $claims),
            ]),
        ]);
    }

    private function staff(string $email = 'ana@example.com'): User
    {
        return User::factory()->staff()->create(['email' => $email]);
    }

    public function test_login_page_shows_both_buttons_and_disables_the_unconfigured_one(): void
    {
        $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/Login')
            ->where('socialProviders', [
                ['key' => 'google', 'label' => 'Google', 'enabled' => true],
                ['key' => 'apple', 'label' => 'Apple', 'enabled' => false],
            ]));
    }

    public function test_unconfigured_provider_returns_404(): void
    {
        $this->get(route('auth.social.redirect', 'apple'))->assertNotFound();
    }

    public function test_staff_signs_in_with_google_and_gets_linked(): void
    {
        $user = $this->staff();
        $flow = $this->startFlow(SocialProvider::Google);
        $this->fakeTokenEndpoint(SocialProvider::Google, ['aud' => 'web-client-id', 'nonce' => $flow['nonce']]);

        $this->get(route('auth.social.callback', ['provider' => 'google', 'state' => $flow['state'], 'code' => 'abc']))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, $user->socialAccounts()->count());

        Http::assertSent(fn (HttpRequest $request) => $request->url() === SocialProvider::Google->tokenUrl()
            && $request['client_secret'] === 'web-secret'
            && $request['code'] === 'abc');
    }

    public function test_state_is_single_use(): void
    {
        $this->staff();
        $flow = $this->startFlow(SocialProvider::Google);
        $this->fakeTokenEndpoint(SocialProvider::Google, ['aud' => 'web-client-id', 'nonce' => $flow['nonce']]);
        $url = route('auth.social.callback', ['provider' => 'google', 'state' => $flow['state'], 'code' => 'abc']);

        $this->get($url);
        auth()->logout();

        $this->get($url)->assertRedirect(route('login'))->assertSessionHas('social_error');
        $this->assertGuest();
    }

    public function test_wrong_nonce_is_rejected(): void
    {
        $this->assertStaffRejectedWith(['aud' => 'web-client-id', 'nonce' => 'other']);
    }

    public function test_token_for_the_app_audience_is_rejected_in_the_panel(): void
    {
        $this->assertStaffRejectedWith(['aud' => 'app-client-id']);
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function assertStaffRejectedWith(array $claims): void
    {
        $this->staff();
        $flow = $this->startFlow(SocialProvider::Google);
        $this->fakeTokenEndpoint(SocialProvider::Google, $claims + ['nonce' => $flow['nonce']]);

        $this->get(route('auth.social.callback', ['provider' => 'google', 'state' => $flow['state'], 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('social_error', 'No se pudo verificar tu cuenta. Inténtalo de nuevo.');

        $this->assertGuest();
    }

    public function test_visitors_cannot_enter_the_panel(): void
    {
        $visitor = User::factory()->create(['email' => 'ana@example.com']);
        $visitor->assignRole(Role::findOrCreate('visitor'));

        $this->assertCallbackFailsWith('acceso al panel');
    }

    public function test_unknown_email_is_rejected_and_no_account_is_created(): void
    {
        $this->assertCallbackFailsWith('No hay una cuenta');
        $this->assertDatabaseCount('users', 0);
    }

    private function assertCallbackFailsWith(string $message): void
    {
        $flow = $this->startFlow(SocialProvider::Google);
        $this->fakeTokenEndpoint(SocialProvider::Google, ['aud' => 'web-client-id', 'nonce' => $flow['nonce']]);

        $this->get(route('auth.social.callback', ['provider' => 'google', 'state' => $flow['state'], 'code' => 'abc']))
            ->assertRedirect(route('login'));

        $this->assertStringContainsString($message, (string) session('social_error'));
        $this->assertGuest();
    }

    public function test_cancelled_flow_shows_a_message(): void
    {
        $flow = $this->startFlow(SocialProvider::Google);

        $this->get(route('auth.social.callback', ['provider' => 'google', 'state' => $flow['state'], 'error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('social_error', 'Se canceló el inicio de sesión con Google.');
    }

    public function test_two_factor_users_go_to_the_challenge(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        $user = User::factory()->staff()->withTwoFactor()->create(['email' => 'ana@example.com']);
        $flow = $this->startFlow(SocialProvider::Google);
        $this->fakeTokenEndpoint(SocialProvider::Google, ['aud' => 'web-client-id', 'nonce' => $flow['nonce']]);

        $this->get(route('auth.social.callback', ['provider' => 'google', 'state' => $flow['state'], 'code' => 'abc']))
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.id', $user->id);

        $this->assertGuest();
    }

    public function test_apple_returns_by_post_and_signs_the_client_secret(): void
    {
        $user = $this->staff();
        $keyPath = $this->appleKeyFile();

        config([
            'services.apple.client_id' => 'com.zoo.web',
            'services.apple.team_id' => 'TEAM123',
            'services.apple.key_id' => 'KEY123',
            'services.apple.private_key' => $keyPath,
        ]);

        $flow = $this->startFlow(SocialProvider::Apple);
        $this->fakeTokenEndpoint(SocialProvider::Apple, ['aud' => 'com.zoo.web', 'nonce' => $flow['nonce']]);

        $this->post(route('auth.social.callback', 'apple'), ['state' => $flow['state'], 'code' => 'abc'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);

        Http::assertSent(function (HttpRequest $request) {
            if ($request->url() !== SocialProvider::Apple->tokenUrl()) {
                return false;
            }

            [$header] = explode('.', (string) $request['client_secret']);
            $header = json_decode((string) base64_decode(strtr($header, '-_', '+/')), true);

            return $header['alg'] === 'ES256' && $header['kid'] === 'KEY123';
        });

        @unlink($keyPath);
    }

    private function appleKeyFile(): string
    {
        $options = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
        $cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (! getenv('OPENSSL_CONF') && is_file($cnf)) {
            $options['config'] = $cnf;
        }

        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $pem, null, $options);

        $path = (string) tempnam(sys_get_temp_dir(), 'apple');
        file_put_contents($path, $pem);

        return $path;
    }
}
