<?php

namespace Tests\Feature\Api;

use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * POST /api/register: declaración de edad, consentimientos opcionales y
 * versión de los textos legales aceptados.
 */
class RegisterTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Level::create(['name' => 'Bronce', 'min_points' => 0, 'max_points' => 499]);
        Role::findOrCreate('visitor');

        config([
            'legal.privacy_version' => '2026-11-01',
            'legal.terms_version' => '2026-11-02',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'Secreta-123',
            'password_confirmation' => 'Secreta-123',
            'age_confirmed' => true,
        ], $overrides);
    }

    public function test_requires_the_age_declaration(): void
    {
        $this->postJson('/api/register', $this->payload(['age_confirmed' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('age_confirmed');

        $this->postJson('/api/register', $this->payload(['age_confirmed' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('age_confirmed');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_stores_the_age_declaration_and_legal_versions(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->postJson('/api/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('success', true);

        $user = User::where('email', 'ana@example.com')->firstOrFail();

        $this->assertTrue($user->age_confirmed_at->equalTo(now()));
        $this->assertTrue($user->legal_accepted_at->equalTo(now()));
        $this->assertSame('2026-11-01', $user->privacy_version);
        $this->assertSame('2026-11-02', $user->terms_version);
        // Sin consentimientos enviados: rechazados.
        $this->assertNull($user->marketing_consent_at);
        $this->assertNull($user->statistics_consent_at);
    }

    public function test_stores_the_optional_consents(): void
    {
        $this->postJson('/api/register', $this->payload([
            'marketing_consent' => true,
            'statistics_consent' => false,
        ]))->assertCreated();

        $user = User::where('email', 'ana@example.com')->firstOrFail();

        $this->assertNotNull($user->marketing_consent_at);
        $this->assertNull($user->statistics_consent_at);
    }

    public function test_rejects_consents_that_are_not_booleans(): void
    {
        $this->postJson('/api/register', $this->payload(['marketing_consent' => 'quizá']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('marketing_consent');
    }
}
