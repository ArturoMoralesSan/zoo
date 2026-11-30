<?php

namespace Tests\Feature\Admin;

use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * Eliminar un usuario desde Administración → Usuarios: mismo borrado que la
 * baja desde la app.
 */
class UserDeletionTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_deletes_personal_data_and_keeps_donations(): void
    {
        Storage::fake('public');

        // Solo el permiso de borrar: cada acción pide únicamente el suyo.
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('staff'));
        $admin->givePermissionTo(Permission::findOrCreate('users.delete'));

        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('visitor'));
        Storage::disk('public')->put('avatars/ana.jpg', 'x');
        $user->profile()->create(['avatar' => 'avatars/ana.jpg']);
        $user->createToken('zooapp');

        $method = PaymentMethod::create(['name' => 'Tarjeta', 'code' => 'card', 'is_active' => true, 'sort_order' => 1]);
        $donation = Donation::create([
            'user_id' => $user->id,
            'payment_method_id' => $method->id,
            'amount' => 80,
            'reference' => 'DON-1',
            'status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertInertiaFlash('toast.type', 'success')
            ->assertInertiaFlash('toast.message', 'Usuario eliminado correctamente.');

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('profiles', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Storage::disk('public')->assertMissing('avatars/ana.jpg');
        $this->assertDatabaseHas('donations', ['id' => $donation->id, 'user_id' => null]);
    }

    public function test_each_action_requires_only_its_own_permission(): void
    {
        $user = User::factory()->create();
        $staff = User::factory()->create();
        $staff->assignRole(Role::findOrCreate('staff'));
        $staff->givePermissionTo(Permission::findOrCreate('users.view'));
        Permission::findOrCreate('users.delete');

        $this->actingAs($staff)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($staff)->delete(route('admin.users.destroy', $user))->assertForbidden();

        $this->assertModelExists($user);
    }

    public function test_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('staff'));
        $admin->givePermissionTo(Permission::findOrCreate('users.delete'));

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($admin);
    }
}
