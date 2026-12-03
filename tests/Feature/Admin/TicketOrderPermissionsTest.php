<?php

namespace Tests\Feature\Admin;

use App\Models\PaymentMethod;
use App\Models\TicketOrder;
use App\Models\TicketType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Cada acción de taquilla pide solo su permiso: el rol staff vende sin poder eliminar.
 */
class TicketOrderPermissionsTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected TicketType $ticketType;

    protected PaymentMethod $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        foreach (['view', 'create', 'delete'] as $action) {
            Permission::findOrCreate("ticket-orders.{$action}");
        }

        $this->ticketType = TicketType::create(['name' => 'General', 'price' => 100, 'is_active' => true]);
        $this->cash = PaymentMethod::create(['name' => 'Efectivo', 'code' => 'cash', 'is_active' => true, 'sort_order' => 1]);
    }

    private function actingWith(string ...$actions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(array_map(fn (string $action) => "ticket-orders.{$action}", $actions));

        $this->actingAs($user);

        return $user;
    }

    private function createOrder(): TicketOrder
    {
        // Pendiente: una orden pagada no se elimina ni con permiso.
        return TicketOrder::create([
            'folio' => 'ZOO-'.uniqid(),
            'source' => 'taquilla',
            'total' => 100,
            'status' => 'pending',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sale(?User $visitor = null): array
    {
        return [
            'user_id' => $visitor?->id,
            'items' => [['ticket_type_id' => $this->ticketType->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $this->cash->id, 'amount' => 200]],
        ];
    }

    public function test_con_ver_y_crear_se_puede_vender_pero_no_eliminar(): void
    {
        $seller = $this->actingWith('view', 'create');
        $visitor = User::factory()->create();
        $order = $this->createOrder();

        $this->get(route('admin.ticket-orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/ticket-orders/Index'));
        $this->get(route('admin.ticket-orders.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/ticket-orders/Create'));
        $this->get(route('admin.ticket-orders.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/ticket-orders/Show'));

        $this->post(route('admin.ticket-orders.store'), $this->sale($visitor))
            ->assertRedirect(route('admin.ticket-orders.index'));

        $this->assertDatabaseHas('ticket_orders', [
            'user_id' => $visitor->id,
            'seller_id' => $seller->id,
            'source' => 'taquilla',
            'status' => 'paid',
        ]);
        $this->assertDatabaseCount('tickets', 2);

        $this->delete(route('admin.ticket-orders.destroy', $order))->assertForbidden();
        $this->assertModelExists($order);
    }

    public function test_con_solo_ver_no_se_puede_vender(): void
    {
        $this->actingWith('view');

        $this->get(route('admin.ticket-orders.index'))->assertOk();
        $this->get(route('admin.ticket-orders.create'))->assertForbidden();
        $this->post(route('admin.ticket-orders.store'), $this->sale())->assertForbidden();

        $this->assertDatabaseCount('ticket_orders', 0);
    }

    public function test_eliminar_pide_solo_su_permiso(): void
    {
        $this->actingWith('delete');
        $order = $this->createOrder();

        $this->get(route('admin.ticket-orders.index'))->assertForbidden();
        $this->delete(route('admin.ticket-orders.destroy', $order))->assertRedirect(route('admin.ticket-orders.index'));

        $this->assertModelMissing($order);
    }
}
