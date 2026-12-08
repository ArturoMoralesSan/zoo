<?php

namespace Tests\Feature\Admin;

use App\Models\DiplomaSetting;
use App\Models\Level;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class DiplomaSettingTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected User $admin;

    protected Level $gold;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Permission::findOrCreate('diplomas.edit');

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('admin'));
        $this->admin->givePermissionTo('diplomas.edit');

        Level::query()->delete();
        $this->gold = Level::create(['name' => 'Oro', 'min_points' => 1500, 'max_points' => 2999]);
    }

    public function test_requires_permission(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole(Role::findOrCreate('staff'));

        $this->actingAs($staff)->get(route('admin.diploma.edit'))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.diploma.update'), [])->assertForbidden();
        $this->actingAs($staff)->get(route('admin.diploma.preview'))->assertForbidden();
    }

    public function test_shows_the_settings_with_gold_by_default(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.diploma.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/diploma/Edit')
                ->where('setting.level_id', $this->gold->id)
                ->where('setting.min_donation_amount', fn ($amount) => (float) $amount === (float) DiplomaSetting::DEFAULT_MIN_DONATION)
                ->where('setting.is_enabled', true)
                ->has('levels', 1));
    }

    public function test_updates_the_settings(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.diploma.update'), [
                'is_enabled' => true,
                'level_id' => null,
                'min_donation_amount' => 2500,
                'signer_name' => '  Dra. Ana López ',
                'signer_title' => '',
            ])
            ->assertRedirect(route('admin.diploma.edit'))
            ->assertSessionHasNoErrors();

        $setting = DiplomaSetting::current();
        $this->assertNull($setting->level_id);
        $this->assertSame('2500.00', $setting->min_donation_amount);
        $this->assertSame('Dra. Ana López', $setting->signer_name);
        $this->assertNull($setting->signer_title);
    }

    public function test_requires_at_least_one_condition(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.diploma.update'), [
                'is_enabled' => true,
                'level_id' => null,
                'min_donation_amount' => null,
            ])
            ->assertSessionHasErrors(['level_id', 'min_donation_amount']);
    }

    public function test_preview_returns_a_pdf(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.diploma.preview'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }
}
