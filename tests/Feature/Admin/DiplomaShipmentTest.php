<?php

namespace Tests\Feature\Admin;

use App\Enums\DiplomaShipmentStatus;
use App\Models\DiplomaShipment;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Panel: Gamificación → Envíos de diplomas.
 */
class DiplomaShipmentTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected User $admin;

    protected DiplomaShipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        foreach (['diploma-shipments.view', 'diploma-shipments.edit'] as $permission) {
            Permission::findOrCreate($permission);
        }

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('admin'));
        $this->admin->givePermissionTo(['diploma-shipments.view', 'diploma-shipments.edit']);

        $visitor = User::factory()->create(['email' => 'ana@example.com']);
        $visitor->assignRole(Role::findOrCreate('visitor'));

        $this->shipment = $visitor->diplomaShipments()->create([
            'recipient_name' => 'Ana Pérez',
            'address' => 'Av. Reforma 10',
            'postal_code' => '06000',
        ]);
    }

    public function test_index_lists_and_filters_shipments(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.diploma-shipments.index', ['status' => 'pending', 'search' => '06000']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/diploma-shipments/Index')
                ->has('shipments.data', 1)
                ->where('shipments.data.0.email', 'ana@example.com')
                ->where('shipments.data.0.status_label', 'Pendiente'));

        $this->actingAs($this->admin)
            ->get(route('admin.diploma-shipments.index', ['status' => 'shipped']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('shipments.data', 0));
    }

    public function test_marking_as_shipped_sets_the_date_and_tracking(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.diploma-shipments.update', $this->shipment), [
                'status' => 'shipped',
                'tracking_number' => 'ABC123',
            ])
            ->assertRedirect(route('admin.diploma-shipments.index'));

        $shipment = $this->shipment->fresh();
        $this->assertSame(DiplomaShipmentStatus::Shipped, $shipment?->status);
        $this->assertSame('ABC123', $shipment->tracking_number);
        $this->assertNotNull($shipment->shipped_at);

        // Volver a pendiente borra la fecha de envío.
        $this->actingAs($this->admin)
            ->put(route('admin.diploma-shipments.update', $this->shipment), ['status' => 'pending']);
        $this->assertNull($this->shipment->fresh()?->shipped_at);
    }

    public function test_pdf_is_generated_with_the_recipient_name(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.diploma-shipments.pdf', $this->shipment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_staff_without_the_permission_gets_403(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.diploma-shipments.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.diploma-shipments.pdf', $this->shipment))->assertForbidden();
        $this->actingAs($staff)
            ->put(route('admin.diploma-shipments.update', $this->shipment), ['status' => 'shipped'])
            ->assertForbidden();
    }

    public function test_view_only_cannot_update(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole(Role::findOrCreate('staff'));
        $viewer->givePermissionTo('diploma-shipments.view');

        $this->actingAs($viewer)->get(route('admin.diploma-shipments.edit', $this->shipment))->assertOk();
        $this->actingAs($viewer)
            ->put(route('admin.diploma-shipments.update', $this->shipment), ['status' => 'shipped'])
            ->assertForbidden();
    }
}
