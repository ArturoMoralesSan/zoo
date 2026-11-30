<?php

use App\Models\Link;
use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Solicitudes de baja (Administración): permisos y enlace del menú.
 *
 * En una base existente se dan a admin y se agrega el enlace sin volver a
 * correr los seeders (RolesAndPermissionsSeeder sobrescribe los permisos
 * editados en el panel). En una instalación nueva los crean los seeders.
 */
return new class extends Migration
{
    private const PERMISSIONS = ['account_deletions.view', 'account_deletions.handle'];

    public function up(): void
    {
        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        if (! $admin) {
            return;
        }

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $admin->givePermissionTo(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $menu = Menu::query()->where('name', 'Administración')->first();

        if ($menu) {
            Link::updateOrCreate(
                ['menu_id' => $menu->id, 'name' => 'Solicitudes de baja'],
                [
                    'icon' => 'UserX',
                    'order' => 5,
                    'route' => 'admin.account-deletion-requests.index',
                    'permission_id' => Permission::query()
                        ->where('name', 'account_deletions.view')
                        ->where('guard_name', 'web')
                        ->value('id'),
                ]
            );
        }
    }

    public function down(): void
    {
        Link::query()->where('route', 'admin.account-deletion-requests.index')->delete();
        Permission::query()->whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
