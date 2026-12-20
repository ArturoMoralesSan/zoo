<?php

namespace Tests\Feature\Admin;

use App\Models\Reward;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class RewardImageTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->staff()->create();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $this->admin->givePermissionTo(Permission::findOrCreate("rewards.{$action}"));
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return ['name' => 'Llavero', 'points' => 100, 'stock' => 5, 'is_active' => '1', ...$extra];
    }

    private function reward(?string $image): Reward
    {
        if ($image) {
            Storage::disk('public')->put($image, 'x');
        }

        return Reward::create($this->payload(['image' => $image]));
    }

    private function png(): UploadedFile
    {
        // PNG de 1 × 1: no depende de que PHP tenga GD.
        return UploadedFile::fake()->createWithContent('foto.png', (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    public function test_store_saves_the_uploaded_image(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.rewards.store'), $this->payload(['image' => $this->png()]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.rewards.index'));

        $image = (string) Reward::firstOrFail()->image;

        $this->assertMatchesRegularExpression('#^rewards/[0-9a-f-]+\.png$#', $image);
        Storage::disk('public')->assertExists($image);
    }

    public function test_rejects_a_path_or_a_file_that_is_not_an_image(): void
    {
        $this->actingAs($this->admin);

        // Archivo real: el falso de Laravel deduce el tipo por el nombre.
        $path = (string) tempnam(sys_get_temp_dir(), 'reward');
        file_put_contents($path, '<?php echo 1;');
        $script = new UploadedFile($path, 'foto.png', 'image/png', null, true);

        foreach (['rewards/foto.jpg', $script] as $image) {
            $this->post(route('admin.rewards.store'), $this->payload(['image' => $image]))
                ->assertSessionHasErrors('image');
        }

        $this->assertSame(0, Reward::count());
    }

    public function test_update_keeps_replaces_and_removes_the_image(): void
    {
        $reward = $this->reward('rewards/vieja.png');
        $url = route('admin.rewards.update', $reward);
        $this->actingAs($this->admin);

        $this->put($url, $this->payload(['image' => null, 'remove_image' => '0']))->assertSessionHasNoErrors();
        $this->assertSame('rewards/vieja.png', $reward->refresh()->image);

        $this->put($url, $this->payload(['image' => $this->png()]))->assertSessionHasNoErrors();
        $new = (string) $reward->refresh()->image;
        Storage::disk('public')->assertMissing('rewards/vieja.png');
        Storage::disk('public')->assertExists($new);

        $this->put($url, $this->payload(['remove_image' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($reward->refresh()->image);
        Storage::disk('public')->assertMissing($new);
    }

    public function test_destroy_deletes_only_its_own_files(): void
    {
        $own = $this->reward('rewards/propia.png');
        $foreign = $this->reward('cards/tarjeta.png');
        $this->actingAs($this->admin);

        $this->delete(route('admin.rewards.destroy', $own));
        $this->delete(route('admin.rewards.destroy', $foreign));

        $this->assertSame(0, Reward::count());
        Storage::disk('public')->assertMissing('rewards/propia.png');
        Storage::disk('public')->assertExists('cards/tarjeta.png');
    }
}
