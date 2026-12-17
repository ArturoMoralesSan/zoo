<?php

use App\Models\Link;
use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Envío del diploma impreso a domicilio: dirección opcional en el perfil,
 * solicitudes de envío, permisos y enlace del menú.
 *
 * Los permisos y el enlace se crean aquí para bases existentes (volver a correr
 * RolesAndPermissionsSeeder sobrescribe los permisos editados en el panel).
 */
return new class extends Migration
{
    private const PERMISSIONS = ['diploma-shipments.view', 'diploma-shipments.edit'];

    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('address')->nullable()->after('avatar');
            $table->string('postal_code', 10)->nullable()->after('address');
        });

        Schema::create('diploma_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Copia de los datos al pedirlo: si luego cambia el perfil, se envía a donde pidió.
            $table->string('recipient_name');
            $table->string('address');
            $table->string('postal_code', 10);
            $table->string('city')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('shipped_at')->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $this->addPermissionsAndLink();
    }

    public function down(): void
    {
        Link::query()->where('route', 'admin.diploma-shipments.index')->delete();
        Permission::query()->whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::dropIfExists('diploma_shipments');

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['address', 'postal_code']);
        });
    }

    private function addPermissionsAndLink(): void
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

        $menu = Menu::query()->where('name', 'Gamificación')->first();

        if ($menu) {
            Link::updateOrCreate(
                ['menu_id' => $menu->id, 'name' => 'Envíos de diplomas'],
                [
                    'icon' => 'Truck',
                    'order' => 8,
                    'route' => 'admin.diploma-shipments.index',
                    'permission_id' => Permission::query()
                        ->where('name', 'diploma-shipments.view')
                        ->where('guard_name', 'web')
                        ->value('id'),
                ]
            );
        }
    }
};
