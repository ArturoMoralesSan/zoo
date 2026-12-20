<?php

use App\Models\Link;
use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Control de acceso (Taquilla): permiso para quemar boletos, rol taquilla y enlace.
 *
 * En una base existente solo agrega, sin volver a correr los seeders
 * (RolesAndPermissionsSeeder sobrescribe los permisos editados en el panel).
 * En una instalación nueva los crean los seeders.
 */
return new class extends Migration
{
    private const PERMISSION = 'tickets.validate';

    public function up(): void
    {
        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        if (! $admin) {
            return;
        }

        Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);

        $admin->givePermissionTo(self::PERMISSION);

        // Vendedor de boletos y encargado de accesos.
        Role::firstOrCreate(['name' => 'taquilla', 'guard_name' => 'web'])->givePermissionTo(
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['dashboard.view', 'ticket-orders.view', 'ticket-orders.create', self::PERMISSION])
                ->get()
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $menu = Menu::query()->where('name', 'Taquilla')->first();

        if ($menu) {
            Link::updateOrCreate(
                ['menu_id' => $menu->id, 'name' => 'Control de acceso'],
                [
                    'icon' => 'ScanLine',
                    'order' => 5,
                    'route' => 'admin.ticket-scanner.index',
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
        // El rol se queda: puede tener usuarios asignados.
        Link::query()->where('route', 'admin.ticket-scanner.index')->delete();
        Permission::query()->where('name', self::PERMISSION)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
