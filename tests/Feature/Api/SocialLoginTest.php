<?php

namespace Tests\Feature\Api;

use App\Enums\SocialProvider;
use App\Models\Level;
use App\Models\SocialAccount;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\Concerns\FakesSocialTokens;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * POST /api/auth/{google|apple}: verificación del id_token, vinculación por
 * correo verificado y alta de visitantes con confirmación de edad.
 */
class SocialLoginTest extends TestCase
{
    use FakesSocialTokens;
    use RefreshesInMemoryDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Level::create(['name' => 'Bronce', 'min_points' => 0, 'max_points' => 499]);
        Role::findOrCreate('visitor');

        config([
            'services.google.app_client_ids' => 'other-client, app-client-id',
            'services.apple.app_client_ids' => 'app-client-id',
            'legal.privacy_version' => '2026-11-01',
            'legal.terms_version' => '2026-11-02',
        ]);

        $this->fakeSocialJwks();
    }

    public function test_new_user_without_age_confirmation_gets_a_reason_to_retry(): void
    {
        $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google),
        ])->assertUnprocessable()
            ->assertJsonPath('data.reason', 'age_confirmation_required');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_creates_a_visitor_without_password_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google, ['name' => 'Ana López']),
            'age_confirmed' => true,
            'marketing_consent' => true,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('created', true)
            ->assertJsonPath('user.name', 'Ana López')
            ->assertJsonPath('user.level.name', 'Bronce')
            ->assertJsonPath('user.has_password', false);

        $this->assertNotEmpty($response->json('token'));

        $user = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->assertFalse($user->hasPassword());
        $this->assertTrue($user->hasRole('visitor'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->age_confirmed_at);
        $this->assertNotNull($user->marketing_consent_at);
        $this->assertNull($user->statistics_consent_at);
        $this->assertSame('2026-11-01', $user->privacy_version);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'sub-123',
        ]);

        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$response->json('token')])
            ->assertOk()
            ->assertJsonPath('user.has_password', false);

        $this->getJson('/api/profile', ['Authorization' => 'Bearer '.$response->json('token')])
            ->assertOk()
            ->assertJsonPath('user.has_password', false)
            ->assertJsonPath('user.social_providers', ['google']);
    }

    public function test_apple_uses_the_name_sent_by_the_app_and_text_email_verified(): void
    {
        $this->postJson('/api/auth/apple', [
            'id_token' => $this->socialIdToken(SocialProvider::Apple, [
                'email' => 'abc@privaterelay.appleid.com',
                'email_verified' => 'true',
            ]),
            'name' => 'Luis',
            'age_confirmed' => true,
        ])->assertCreated()->assertJsonPath('user.name', 'Luis');
    }

    public function test_links_an_existing_account_with_the_same_verified_email(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $user->assignRole('visitor');

        $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google),
        ])->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('user.id', $user->id);

        $this->assertSame(1, $user->socialAccounts()->count());
        $this->assertDatabaseCount('users', 1);
    }

    public function test_linked_account_is_found_by_subject_even_if_the_email_changed(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        $user->socialAccounts()->create(['provider' => 'apple', 'provider_user_id' => 'sub-123']);

        // Apple no siempre repite el correo en inicios posteriores.
        $this->postJson('/api/auth/apple', [
            'id_token' => $this->socialIdToken(SocialProvider::Apple, ['email' => null, 'email_verified' => null]),
        ])->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_unverified_email_is_never_linked_nor_registered(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google, ['email_verified' => false]),
            'age_confirmed' => true,
        ])->assertUnprocessable()->assertJsonPath('data.reason', 'email_required');

        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_rejects_tokens_for_another_audience_issuer_or_expired(): void
    {
        $bad = [
            ['aud' => 'someone-else'],
            ['iss' => 'https://evil.example.com'],
            ['exp' => time() - 3600, 'iat' => time() - 7200],
        ];

        foreach ($bad as $claims) {
            $this->postJson('/api/auth/google', [
                'id_token' => $this->socialIdToken(SocialProvider::Google, $claims),
                'age_confirmed' => true,
            ])->assertUnauthorized()->assertJsonPath('data.reason', 'invalid_token');
        }

        $this->postJson('/api/auth/google', [
            'id_token' => 'not-a-jwt',
            'age_confirmed' => true,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_a_token_signed_with_an_unknown_key(): void
    {
        $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google, [], 'unknown-kid'),
            'age_confirmed' => true,
        ])->assertUnauthorized();
    }

    public function test_checks_the_nonce_raw_or_hashed(): void
    {
        $this->postJson('/api/auth/apple', [
            'id_token' => $this->socialIdToken(SocialProvider::Apple, ['nonce' => hash('sha256', 'abc')]),
            'nonce' => 'abc',
            'age_confirmed' => true,
        ])->assertCreated();

        $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google, ['sub' => 'other', 'nonce' => 'abc']),
            'nonce' => 'xyz',
            'age_confirmed' => true,
        ])->assertUnauthorized();
    }

    public function test_provider_without_app_configuration_is_disabled(): void
    {
        config(['services.apple.app_client_ids' => '']);

        $this->postJson('/api/auth/apple', [
            'id_token' => $this->socialIdToken(SocialProvider::Apple),
        ])->assertNotFound()->assertJsonPath('data.reason', 'provider_disabled');

        $this->postJson('/api/auth/facebook', ['id_token' => 'x'])->assertNotFound();
    }

    public function test_social_only_account_can_be_deleted_without_password_and_unlinks(): void
    {
        $token = $this->postJson('/api/auth/google', [
            'id_token' => $this->socialIdToken(SocialProvider::Google),
            'age_confirmed' => true,
        ])->json('token');

        $this->deleteJson('/api/account', [], ['Authorization' => 'Bearer '.$token])->assertNoContent();

        $this->assertDatabaseCount('users', 0);
        $this->assertSame(0, SocialAccount::query()->count());
    }

    public function test_account_with_password_still_needs_it_to_delete(): void
    {
        $user = User::factory()->create();
        $user->assignRole('visitor');

        $this->deleteJson('/api/account', [], ['Authorization' => 'Bearer '.$user->createToken('zooapp')->plainTextToken])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
