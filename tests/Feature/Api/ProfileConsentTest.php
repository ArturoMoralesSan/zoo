<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Consentimientos opcionales en GET y PUT /api/profile.
 */
class ProfileConsentTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    public function test_profile_returns_the_consents(): void
    {
        $user = User::factory()->create([
            'age_confirmed_at' => '2026-11-20 10:00:00',
            'marketing_consent_at' => '2026-11-20 10:00:00',
            'privacy_version' => '2026-11-01',
            'terms_version' => '2026-11-02',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.consents.marketing_consent', true)
            ->assertJsonPath('user.consents.statistics_consent', false)
            ->assertJsonPath('user.consents.statistics_consent_at', null)
            ->assertJsonPath('user.consents.privacy_version', '2026-11-01')
            ->assertJsonPath('user.consents.terms_version', '2026-11-02')
            ->assertJsonPath('user.consents.age_confirmed_at', fn ($value) => is_string($value));
    }

    public function test_existing_accounts_without_declaration_return_nulls(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.consents.age_confirmed_at', null)
            ->assertJsonPath('user.consents.privacy_version', null)
            ->assertJsonPath('user.consents.marketing_consent', false);
    }

    public function test_profile_update_changes_the_consents(): void
    {
        $accepted = Carbon::parse('2026-11-20 10:00:00');
        $user = User::factory()->create(['marketing_consent_at' => $accepted]);
        Sanctum::actingAs($user);

        Carbon::setTestNow('2026-11-29 12:00:00');

        $this->putJson('/api/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'marketing_consent' => false,
            'statistics_consent' => true,
        ])
            ->assertOk()
            ->assertJsonPath('user.consents.marketing_consent', false)
            ->assertJsonPath('user.consents.statistics_consent', true);

        $user->refresh();
        $this->assertNull($user->marketing_consent_at);
        $this->assertTrue($user->statistics_consent_at->equalTo(now()));
    }

    public function test_profile_update_keeps_consents_that_are_not_sent(): void
    {
        $accepted = Carbon::parse('2026-11-20 10:00:00');
        $user = User::factory()->create(['marketing_consent_at' => $accepted]);
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', [
            'name' => $user->name,
            'email' => $user->email,
            // Volver a aceptar no cambia la fecha original.
            'statistics_consent' => false,
        ])->assertOk();

        $this->assertTrue($user->refresh()->marketing_consent_at->equalTo($accepted));

        $this->putJson('/api/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'marketing_consent' => true,
        ])->assertOk();

        $this->assertTrue($user->refresh()->marketing_consent_at->equalTo($accepted));
    }

    public function test_profile_update_rejects_invalid_consents(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'marketing_consent' => 'tal vez',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('marketing_consent');
    }
}
