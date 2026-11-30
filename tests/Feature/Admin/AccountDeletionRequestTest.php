<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountDeletionRequestStatus;
use App\Models\AccountDeletionRequest;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Formulario público de /eliminar-cuenta y su atención en el panel.
 */
class AccountDeletionRequestTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        foreach (['account_deletions.view', 'account_deletions.handle'] as $permission) {
            Permission::findOrCreate($permission);
        }

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('admin'));
        $this->admin->givePermissionTo(['account_deletions.view', 'account_deletions.handle']);
    }

    private function visitor(string $email = 'ana@example.com'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->assignRole(Role::findOrCreate('visitor'));

        return $user;
    }

    private function pendingRequest(string $email = 'ana@example.com'): AccountDeletionRequest
    {
        return AccountDeletionRequest::create([
            'name' => 'Ana',
            'email' => $email,
            'status' => AccountDeletionRequestStatus::Pending,
        ]);
    }

    // ----- Formulario público -----

    public function test_public_form_stores_a_request(): void
    {
        $this->post('/eliminar-cuenta', [
            'name' => 'Ana',
            'email' => ' Ana@Example.com ',
            'message' => 'Ya no uso la app.',
        ])
            ->assertRedirect(route('account-deletion'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('account_deletion_requests', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'message' => 'Ya no uso la app.',
            'status' => 'pending',
        ]);

        $this->get('/eliminar-cuenta')->assertSee('Recibimos tu solicitud');
    }

    public function test_public_form_validates_its_fields(): void
    {
        $this->post('/eliminar-cuenta', ['name' => '', 'email' => 'no-es-correo'])
            ->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseCount('account_deletion_requests', 0);
    }

    public function test_public_form_does_not_repeat_a_pending_request(): void
    {
        $this->pendingRequest();

        $this->post('/eliminar-cuenta', ['name' => 'Ana', 'email' => 'ana@example.com'])
            ->assertSessionHas('status');

        $this->assertDatabaseCount('account_deletion_requests', 1);
    }

    public function test_public_form_ignores_bots(): void
    {
        $this->post('/eliminar-cuenta', [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'website' => 'https://spam.example',
        ])->assertSessionHas('status');

        $this->assertDatabaseCount('account_deletion_requests', 0);
    }

    // ----- Panel -----

    public function test_index_lists_requests_and_whether_the_account_exists(): void
    {
        $this->visitor();
        $this->pendingRequest();
        $this->pendingRequest('nadie@example.com');

        $this->actingAs($this->admin)
            ->get(route('admin.account-deletion-requests.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/account-deletion-requests/Index')
                ->has('requests.data', 2)
                ->where('requests.data.0.email', 'nadie@example.com')
                ->where('requests.data.0.has_account', false)
                ->where('requests.data.1.has_account', true));
    }

    public function test_panel_requires_the_permission(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole(Role::findOrCreate('staff'));
        $request = $this->pendingRequest();

        $this->actingAs($staff)
            ->get(route('admin.account-deletion-requests.index'))
            ->assertForbidden();

        $staff->givePermissionTo('account_deletions.view');

        $this->actingAs($staff)
            ->put(route('admin.account-deletion-requests.update', $request), ['status' => 'rejected'])
            ->assertForbidden();
    }

    public function test_edit_shows_the_matching_account(): void
    {
        $user = $this->visitor();
        $request = $this->pendingRequest();

        $this->actingAs($this->admin)
            ->get(route('admin.account-deletion-requests.edit', $request))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/account-deletion-requests/Edit')
                ->where('account.id', $user->id)
                ->where('account.can_delete', true));
    }

    public function test_completing_with_delete_account_deletes_it_and_keeps_donations(): void
    {
        $user = $this->visitor();
        $method = PaymentMethod::create(['name' => 'Tarjeta', 'code' => 'card', 'is_active' => true, 'sort_order' => 1]);
        $donation = Donation::create([
            'user_id' => $user->id,
            'payment_method_id' => $method->id,
            'amount' => 80,
            'reference' => 'DON-1',
            'status' => 'completed',
        ]);
        $request = $this->pendingRequest();

        $this->actingAs($this->admin)
            ->put(route('admin.account-deletion-requests.update', $request), [
                'status' => 'completed',
                'notes' => 'Identidad confirmada por correo.',
                'delete_account' => true,
            ])
            ->assertRedirect(route('admin.account-deletion-requests.index'));

        $this->assertModelMissing($user);
        $this->assertDatabaseHas('donations', ['id' => $donation->id, 'user_id' => null]);

        $request->refresh();
        $this->assertSame(AccountDeletionRequestStatus::Completed, $request->status);
        $this->assertTrue($request->account_deleted);
        $this->assertSame($this->admin->id, $request->handled_by);
        $this->assertNotNull($request->handled_at);
        $this->assertSame('Identidad confirmada por correo.', $request->notes);
    }

    public function test_rejecting_keeps_the_account(): void
    {
        $user = $this->visitor();
        $request = $this->pendingRequest();

        $this->actingAs($this->admin)
            ->put(route('admin.account-deletion-requests.update', $request), [
                'status' => 'rejected',
                'notes' => 'No respondió.',
            ])
            ->assertRedirect();

        $this->assertModelExists($user);
        $this->assertSame(AccountDeletionRequestStatus::Rejected, $request->refresh()->status);
        $this->assertFalse($request->account_deleted);
    }

    public function test_delete_account_is_refused_when_not_possible(): void
    {
        // Sin marcarla como atendida.
        $user = $this->visitor();
        $request = $this->pendingRequest();

        $this->actingAs($this->admin)
            ->put(route('admin.account-deletion-requests.update', $request), [
                'status' => 'rejected',
                'delete_account' => true,
            ])
            ->assertSessionHasErrors('delete_account');

        // Cuenta del panel.
        $user->assignRole(Role::findOrCreate('staff'));

        $this->actingAs($this->admin)
            ->put(route('admin.account-deletion-requests.update', $request), [
                'status' => 'completed',
                'delete_account' => true,
            ])
            ->assertSessionHasErrors('delete_account');

        // Sin cuenta con ese correo.
        $orphan = $this->pendingRequest('nadie@example.com');

        $this->actingAs($this->admin)
            ->put(route('admin.account-deletion-requests.update', $orphan), [
                'status' => 'completed',
                'delete_account' => true,
            ])
            ->assertSessionHasErrors('delete_account');

        $this->assertModelExists($user);
        $this->assertSame(AccountDeletionRequestStatus::Pending, $request->refresh()->status);
    }
}
