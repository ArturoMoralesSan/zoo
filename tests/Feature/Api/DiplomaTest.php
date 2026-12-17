<?php

namespace Tests\Feature\Api;

use App\Models\DiplomaSetting;
use App\Models\Donation;
use App\Models\Level;
use App\Models\PaymentMethod;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class DiplomaTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected Level $silver;

    protected Level $gold;

    protected Level $platinum;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Level::query()->delete();
        Level::create(['name' => 'Bronce', 'min_points' => 0, 'max_points' => 499]);
        $this->silver = Level::create(['name' => 'Plata', 'min_points' => 500, 'max_points' => 1499]);
        $this->gold = Level::create(['name' => 'Oro', 'min_points' => 1500, 'max_points' => 2999]);
        $this->platinum = Level::create(['name' => 'Platino', 'min_points' => 3000, 'max_points' => null]);

        $this->user = User::factory()->create(['name' => 'Ana Pérez', 'level_id' => $this->silver->id]);
        Sanctum::actingAs($this->user);
    }

    private function donate(float $amount, string $status = 'completed', ?User $user = null): void
    {
        $method = PaymentMethod::firstOrCreate(
            ['code' => 'cash'],
            ['name' => 'Efectivo', 'is_active' => true, 'sort_order' => 1]
        );

        Donation::create([
            'user_id' => ($user ?? $this->user)->id,
            'payment_method_id' => $method->id,
            'amount' => $amount,
            'reference' => 'DON-'.uniqid(),
            'status' => $status,
        ]);
    }

    public function test_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson(route('api.diploma.show'))->assertUnauthorized();
        $this->getJson(route('api.diploma.download'))->assertUnauthorized();
    }

    public function test_defaults_to_gold_level_and_configured_amount(): void
    {
        $this->getJson(route('api.diploma.show'))
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'enabled' => true,
                    'eligible' => false,
                    'reasons' => [],
                    'level' => ['required' => 'Oro', 'current' => 'Plata', 'reached' => false],
                    'donations' => [
                        'required' => (float) DiplomaSetting::DEFAULT_MIN_DONATION,
                        'total' => 0,
                        'reached' => false,
                    ],
                    'shipping' => [
                        'address_complete' => false,
                        'can_request' => false,
                        'request' => null,
                    ],
                ],
            ]);
    }

    public function test_gold_level_or_higher_is_eligible(): void
    {
        $this->user->update(['level_id' => $this->platinum->id]);

        $this->getJson(route('api.diploma.show'))
            ->assertOk()
            ->assertJsonPath('data.eligible', true)
            ->assertJsonPath('data.reasons', ['level']);
    }

    public function test_only_completed_donations_of_the_user_count(): void
    {
        DiplomaSetting::current()->update(['min_donation_amount' => 500]);

        $this->donate(300);
        $this->donate(400, 'pending');
        $this->donate(900, 'completed', User::factory()->create());

        $this->getJson(route('api.diploma.show'))
            ->assertJsonPath('data.eligible', false)
            ->assertJsonPath('data.donations.total', 300);

        $this->donate(200);

        $this->getJson(route('api.diploma.show'))
            ->assertJsonPath('data.eligible', true)
            ->assertJsonPath('data.reasons', ['donation'])
            ->assertJsonPath('data.donations.total', 500);
    }

    public function test_a_condition_set_to_null_does_not_count(): void
    {
        DiplomaSetting::current()->update(['level_id' => null]);
        $this->user->update(['level_id' => $this->platinum->id]);

        $this->getJson(route('api.diploma.show'))
            ->assertJsonPath('data.eligible', false)
            ->assertJsonPath('data.level.required', null);
    }

    public function test_download_refuses_when_not_eligible(): void
    {
        $this->getJson(route('api.diploma.download'))
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.reason', 'not_eligible');
    }

    public function test_download_refuses_when_disabled(): void
    {
        DiplomaSetting::current()->update(['is_enabled' => false]);
        $this->user->update(['level_id' => $this->gold->id]);

        $this->getJson(route('api.diploma.show'))
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.eligible', false);

        $this->getJson(route('api.diploma.download'))
            ->assertNotFound()
            ->assertJsonPath('data.reason', 'disabled');
    }

    public function test_download_returns_a_pdf_when_eligible(): void
    {
        $this->user->update(['level_id' => $this->gold->id]);

        $response = $this->get(route('api.diploma.download'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }
}
