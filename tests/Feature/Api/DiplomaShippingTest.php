<?php

namespace Tests\Feature\Api;

use App\Enums\DiplomaShipmentStatus;
use App\Models\DiplomaShipment;
use App\Models\Level;
use App\Models\User;
use App\Services\Account\AccountDeletionService;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Dirección opcional del perfil y envío del diploma impreso a domicilio.
 */
class DiplomaShippingTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected Level $gold;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Level::query()->delete();
        $bronze = Level::create(['name' => 'Bronce', 'min_points' => 0, 'max_points' => 1499]);
        $this->gold = Level::create(['name' => 'Oro', 'min_points' => 1500, 'max_points' => null]);
        Role::findOrCreate('visitor');

        $this->user = User::factory()->create(['name' => 'Ana Pérez', 'level_id' => $bronze->id]);
        $this->user->assignRole('visitor');
        Sanctum::actingAs($this->user);
    }

    private function makeEligible(): void
    {
        $this->user->update(['level_id' => $this->gold->id]);
    }

    private function saveAddress(): void
    {
        $this->user->profile()->create([
            'address' => 'Av. Reforma 10, Col. Centro',
            'postal_code' => '06000',
            'city' => 'CDMX',
            'phone' => '5512345678',
        ]);
    }

    public function test_register_accepts_optional_address_and_validates_postal_code(): void
    {
        $this->app['auth']->forgetGuards();

        $payload = [
            'name' => 'Luis',
            'email' => 'luis@example.com',
            'password' => 'Secreta-123',
            'password_confirmation' => 'Secreta-123',
            'age_confirmed' => true,
        ];

        $this->postJson('/api/register', $payload + ['postal_code' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['postal_code' => 'El código postal debe tener 5 dígitos.']);

        $this->postJson('/api/register', $payload + ['address' => 'Calle 1', 'postal_code' => '44100'])
            ->assertCreated();

        $profile = User::query()->where('email', 'luis@example.com')->firstOrFail()->profile;
        $this->assertSame('Calle 1', $profile?->address);
        $this->assertSame('44100', $profile?->postal_code);

        // Sin dirección no se crea un perfil vacío.
        $this->postJson('/api/register', array_merge($payload, ['email' => 'eva@example.com']))->assertCreated();
        $this->assertNull(User::query()->where('email', 'eva@example.com')->firstOrFail()->profile);
    }

    public function test_profile_saves_and_returns_the_address(): void
    {
        $this->putJson('/api/profile', [
            'name' => 'Ana Pérez',
            'email' => $this->user->email,
            'address' => 'Av. Reforma 10',
            'postal_code' => '06000',
        ])->assertOk()
            ->assertJsonPath('user.profile.address', 'Av. Reforma 10')
            ->assertJsonPath('user.profile.postal_code', '06000');

        $this->getJson('/api/profile')->assertJsonPath('user.profile.postal_code', '06000');
    }

    public function test_profile_update_without_the_fields_keeps_the_address(): void
    {
        $this->saveAddress();

        // Una versión de la app que aún no conoce estos campos.
        $this->putJson('/api/profile', [
            'name' => 'Ana Pérez',
            'email' => $this->user->email,
        ])->assertOk()->assertJsonPath('user.profile.address', 'Av. Reforma 10, Col. Centro');

        $this->putJson('/api/profile', [
            'name' => 'Ana Pérez',
            'email' => $this->user->email,
            'address' => null,
        ])->assertOk()->assertJsonPath('user.profile.address', null);
    }

    public function test_not_eligible_cannot_request_shipping(): void
    {
        $this->saveAddress();

        $this->postJson(route('api.diploma.shipping'))
            ->assertForbidden()
            ->assertJsonPath('data.reason', 'not_eligible');
    }

    public function test_eligible_without_address_gets_address_required(): void
    {
        $this->makeEligible();

        $this->getJson(route('api.diploma.show'))
            ->assertJsonPath('data.shipping.address_complete', false)
            ->assertJsonPath('data.shipping.can_request', false);

        $this->postJson(route('api.diploma.shipping'))
            ->assertUnprocessable()
            ->assertJsonPath('data.reason', 'address_required');
    }

    public function test_eligible_with_address_requests_once_with_a_copy_of_the_address(): void
    {
        $this->makeEligible();
        $this->saveAddress();

        $this->getJson(route('api.diploma.show'))->assertJsonPath('data.shipping.can_request', true);

        $this->postJson(route('api.diploma.shipping'))
            ->assertCreated()
            ->assertJsonPath('data.shipping.can_request', false)
            ->assertJsonPath('data.shipping.request.status', 'pending')
            ->assertJsonPath('data.shipping.request.postal_code', '06000');

        $shipment = DiplomaShipment::query()->sole();
        $this->assertSame('Ana Pérez', $shipment->recipient_name);
        $this->assertSame('CDMX', $shipment->city);

        // Cambiar el perfil después no cambia a dónde se envía.
        $this->user->profile->update(['address' => 'Otra calle']);
        $this->assertSame('Av. Reforma 10, Col. Centro', $shipment->fresh()?->address);

        $this->postJson(route('api.diploma.shipping'))
            ->assertConflict()
            ->assertJsonPath('data.reason', 'already_requested');
    }

    public function test_a_cancelled_shipment_allows_a_new_request(): void
    {
        $this->makeEligible();
        $this->saveAddress();
        $this->user->diplomaShipments()->create([
            'recipient_name' => 'Ana',
            'address' => 'X',
            'postal_code' => '06000',
            'status' => DiplomaShipmentStatus::Cancelled,
        ]);

        $this->postJson(route('api.diploma.shipping'))->assertCreated();
        $this->assertSame(2, DiplomaShipment::query()->count());
    }

    public function test_shipped_status_and_tracking_reach_the_app(): void
    {
        $this->makeEligible();
        $this->user->diplomaShipments()->create([
            'recipient_name' => 'Ana',
            'address' => 'X',
            'postal_code' => '06000',
            'status' => DiplomaShipmentStatus::Shipped,
            'shipped_at' => now(),
            'tracking_number' => 'ABC123',
        ]);

        $this->getJson(route('api.diploma.show'))
            ->assertJsonPath('data.shipping.request.status', 'shipped')
            ->assertJsonPath('data.shipping.request.tracking_number', 'ABC123')
            ->assertJsonPath('data.shipping.can_request', false);
    }

    public function test_account_deletion_removes_shipments(): void
    {
        $this->user->diplomaShipments()->create([
            'recipient_name' => 'Ana',
            'address' => 'X',
            'postal_code' => '06000',
        ]);

        app(AccountDeletionService::class)->delete($this->user);

        $this->assertSame(0, DiplomaShipment::query()->count());
    }
}
