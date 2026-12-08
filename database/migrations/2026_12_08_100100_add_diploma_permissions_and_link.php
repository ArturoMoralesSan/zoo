<?php

use App\Models\Link;
use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Diploma (Gamificación): permiso y enlace del menú.
 *
 * En una base existente se da a admin y se agrega el enlace sin volver a
 * correr los seeders (RolesAndPermissionsSeeder sobrescribe los permisos
 * editados en el panel). En una instalación nueva los crean los seeders.
 */
return new class extends Migration
{
    private const PERMISSION = 'diplomas.edit';

    public function up(): void
    {
        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        if (! $admin) {
            return;
        }

        Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);

        $admin->givePermissionTo(self::PERMISSION);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $menu = Menu::query()->where('name', 'Gamificación')->first();

        if ($menu) {
            Link::updateOrCreate(
                ['menu_id' => $menu->id, 'name' => 'Diploma'],
                [
                    'icon' => 'Award',
                    'order' => 7,
                    'route' => 'admin.diploma.edit',
                    'permission_id' => Permission::query()
                        ->where('name', self::PERMISSION)
                        ->where('guard_name', 'web')
                        ->value('id'),
                ]
            );
        }
    }

    public function down(): void
    {
        Link::query()->where('route', 'admin.diploma.edit')->delete();
        Permission::query()->where('name', self::PERMISSION)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
