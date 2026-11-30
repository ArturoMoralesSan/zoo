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

    public function test_deletes_personal_data_and_keeps_donations(): void
    {
        Storage::fake('public');

        // La ruta usa ->middleware([...]) con llaves: pide los cuatro permisos.
        $permissions = ['users.view', 'users.create', 'users.edit', 'users.delete'];
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));
        $admin->givePermissionTo($permissions);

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
            ->assertRedirect(route('admin.users.index'));

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('profiles', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Storage::disk('public')->assertMissing('avatars/ana.jpg');
        $this->assertDatabaseHas('donations', ['id' => $donation->id, 'user_id' => null]);
    }
}
