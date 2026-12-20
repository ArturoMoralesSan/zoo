<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketType;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class TicketScannerTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    private TicketType $entry;

    private TicketType $aviary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([RolesAndPermissionsSeeder::class, MenuSeeder::class]);

        $this->entry = TicketType::create(['name' => 'Entrada', 'price' => 50]);
        $this->aviary = TicketType::create(['name' => 'Aviario', 'price' => 20]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function ticket(?TicketType $type = null, string $status = 'active', string $orderStatus = 'paid'): Ticket
    {
        $type ??= $this->entry;

        $order = TicketOrder::create([
            'folio' => 'ZOO-'.uniqid(),
            'source' => 'taquilla',
            'total' => 50,
            'status' => $orderStatus,
            'paid_at' => $orderStatus === 'paid' ? now() : null,
        ]);
        $item = $order->items()->create([
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => 50,
            'subtotal' => 50,
        ]);

        return Ticket::create([
            'ticket_order_id' => $order->id,
            'ticket_order_item_id' => $item->id,
            'ticket_type_id' => $type->id,
            'qr_token' => (string) Str::uuid(),
            'status' => $status,
        ]);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function roles(): array
    {
        return [
            'SuperAdmin' => ['SuperAdmin', true],
            'admin' => ['admin', true],
            'taquilla' => ['taquilla', true],
            'staff' => ['staff', false],
            'visitor' => ['visitor', false],
        ];
    }

    #[DataProvider('roles')]
    public function test_only_the_allowed_roles_can_scan_from_the_app(string $role, bool $allowed): void
    {
        $ticket = $this->ticket();
        Sanctum::actingAs($this->userWithRole($role));

        $this->getJson(route('api.tickets.scanner'))
            ->assertOk()
            ->assertJsonPath('data.can_validate', $allowed);

        $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token])
            ->assertStatus($allowed ? 200 : 403);

        $this->assertSame($allowed ? 'used' : 'active', $ticket->refresh()->status);
    }

    public function test_a_ticket_gives_access_only_once(): void
    {
        $user = $this->userWithRole('taquilla');
        $ticket = $this->ticket($this->aviary);
        Sanctum::actingAs($user);

        $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token])
            ->assertOk()
            ->assertJsonPath('data.ticket.type.name', 'Aviario')
            ->assertJsonPath('data.ticket.status', 'used');

        $ticket->refresh();
        $this->assertNotNull($ticket->used_at);
        $this->assertSame($user->id, $ticket->validated_by);

        $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token])
            ->assertConflict()
            ->assertJsonPath('data.reason', 'already_used')
            ->assertJsonPath('data.ticket.validated_by', $user->name);
    }

    public function test_shows_the_customer_and_the_rest_of_the_sale(): void
    {
        $ticket = $this->ticket();
        $ticket->order->update(['user_id' => User::factory()->create(['name' => 'Ana López'])->id]);

        foreach ([$this->entry, $this->aviary] as $type) {
            Ticket::create([
                ...$ticket->only(['ticket_order_id', 'ticket_order_item_id']),
                'ticket_type_id' => $type->id,
                'qr_token' => (string) Str::uuid(),
                'status' => 'active',
            ]);
        }

        Sanctum::actingAs($this->userWithRole('taquilla'));

        $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token, 'preview' => true])
            ->assertOk()
            ->assertJsonPath('data.ticket.customer', 'Ana López')
            ->assertJsonPath('data.ticket.sale', [
                'total' => 3,
                'used' => 0,
                'types' => [['name' => 'Entrada', 'count' => 2], ['name' => 'Aviario', 'count' => 1]],
            ]);

        $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token])
            ->assertOk()
            ->assertJsonPath('data.ticket.sale.used', 1);
    }

    public function test_preview_does_not_use_the_ticket(): void
    {
        $ticket = $this->ticket();
        Sanctum::actingAs($this->userWithRole('taquilla'));

        $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token, 'preview' => true])
            ->assertOk()
            ->assertJsonPath('data.ticket.status', 'active');

        $this->assertNull($ticket->refresh()->used_at);
    }

    public function test_refuses_unknown_unpaid_and_cancelled_tickets(): void
    {
        Sanctum::actingAs($this->userWithRole('taquilla'));

        $this->postJson(route('api.tickets.scan'), ['qr_token' => 'otro-qr'])
            ->assertNotFound()
            ->assertJsonPath('data.reason', 'not_found');

        $cases = [
            ['pending', 'pending', 'not_paid'],
            ['cancelled', 'paid', 'not_active'],
            ['active', 'refunded', 'not_active'],
        ];

        foreach ($cases as [$status, $orderStatus, $reason]) {
            $ticket = $this->ticket(status: $status, orderStatus: $orderStatus);

            $this->postJson(route('api.tickets.scan'), ['qr_token' => $ticket->qr_token])
                ->assertConflict()
                ->assertJsonPath('data.reason', $reason);

            $this->assertNull($ticket->refresh()->used_at);
        }
    }

    public function test_the_panel_scans_with_the_same_rules(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->userWithRole('staff'));
        $this->get(route('admin.ticket-scanner.index'))->assertForbidden();
        $this->postJson(route('admin.ticket-scanner.store'), ['qr_token' => $ticket->qr_token])->assertForbidden();

        $this->actingAs($this->userWithRole('taquilla'));
        $this->get(route('admin.ticket-scanner.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/ticket-scanner/Index'));
        $this->postJson(route('admin.ticket-scanner.store'), ['qr_token' => $ticket->qr_token])
            ->assertOk()
            ->assertJsonPath('data.ticket.type.name', 'Entrada');
        $this->postJson(route('admin.ticket-scanner.store'), ['qr_token' => $ticket->qr_token])
            ->assertConflict();
    }
}
