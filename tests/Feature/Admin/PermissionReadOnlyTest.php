<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class PermissionReadOnlyTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    public function test_permissions_can_be_listed_and_created_but_not_edited_or_deleted(): void
    {
        $this->withoutVite();

        $user = User::factory()->staff()->create();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $user->givePermissionTo(Permission::findOrCreate("permissions.{$action}"));
        }

        $permission = Permission::findOrCreate('demo.view');
        $url = route('admin.permissions.index').'/'.$permission->id;
        $this->actingAs($user);

        $this->get(route('admin.permissions.index'))->assertOk();
        $this->post(route('admin.permissions.store'), ['name' => 'demo.create'])
            ->assertRedirect(route('admin.permissions.index'));
        $this->assertDatabaseHas('permissions', ['name' => 'demo.create']);

        $this->get($url.'/edit')->assertNotFound();
        $this->put($url, ['name' => 'otro'])->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'name' => 'demo.view']);
    }
}
