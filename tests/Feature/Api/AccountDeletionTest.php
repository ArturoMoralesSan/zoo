<?php

namespace Tests\Feature\Api;

use App\Models\Card;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\Reward;
use App\Models\Species;
use App\Models\SpeciesCategory;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

/**
 * DELETE /api/account: baja de la cuenta desde la app (aviso de privacidad,
 * secciones 6 y 7).
 */
class AccountDeletionTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected User $user;

    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->user = User::factory()->create(['email' => 'ana@example.com']);
        $this->user->assignRole(Role::findOrCreate('visitor'));
        $this->token = $this->user->createToken('zooapp')->plainTextToken;
    }

    /**
     * @return array<string, string>
     */
    private function auth(): array
    {
        return ['Authorization' => 'Bearer '.$this->token];
    }

    public function test_guest_gets_401(): void
    {
        $this->deleteJson('/api/account', ['password' => 'password'])
            ->assertUnauthorized();
    }

    public function test_wrong_password_gets_422_and_keeps_the_account(): void
    {
        $this->deleteJson('/api/account', ['password' => 'otra'], $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->deleteJson('/api/account', [], $this->auth())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertModelExists($this->user);
    }

    public function test_panel_accounts_cannot_be_deleted_from_the_app(): void
    {
        $this->user->assignRole(Role::findOrCreate('staff'));

        $this->deleteJson('/api/account', ['password' => 'password'], $this->auth())
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertModelExists($this->user);
    }

    public function test_deletes_personal_data_and_keeps_fiscal_records_anonymised(): void
    {
        $user = $this->user;
        $seller = User::factory()->create();

        // Perfil con foto.
        Storage::disk('public')->put('avatars/ana.jpg', UploadedFile::fake()->image('a.jpg')->getContent());
        $user->profile()->create(['phone' => '6181234567', 'avatar' => 'avatars/ana.jpg']);

        // Juego.
        $card = $this->createCard();
        $user->cardCaptures()->create(['card_id' => $card->id, 'captured_at' => now()]);
        $user->cardQuizStates()->create(['card_id' => $card->id, 'failed_attempts' => 1]);
        $user->quizAttempts()->create([
            'card_id' => $card->id,
            'question_ids' => [1],
            'status' => 'won',
            'correct_count' => 1,
            'total_questions' => 1,
        ]);
        $user->pointMovements()->create(['points' => 10, 'type' => 'earned', 'description' => 'Prueba']);
        $reward = Reward::create(['name' => 'Peluche', 'points' => 10, 'stock' => 5, 'is_active' => true]);
        $user->rewardRedemptions()->create([
            'reward_id' => $reward->id,
            'points' => 10,
            'folio' => 'RW-1',
            'status' => 'completed',
            'redeemed_at' => now(),
        ]);

        // Registros fiscales.
        $method = PaymentMethod::create(['name' => 'Tarjeta', 'code' => 'card', 'is_active' => true, 'sort_order' => 1]);
        $type = TicketType::create(['name' => 'General', 'price' => 100, 'is_active' => true]);
        $order = TicketOrder::create([
            'folio' => 'BOL-1',
            'user_id' => $user->id,
            'seller_id' => $seller->id,
            'source' => 'app',
            'subtotal' => 100,
            'total' => 100,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $item = $order->items()->create([
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);
        $ticket = Ticket::create([
            'ticket_order_id' => $order->id,
            'ticket_order_item_id' => $item->id,
            'ticket_type_id' => $type->id,
            'qr_token' => 'qr-1',
            'status' => 'active',
        ]);
        $donation = Donation::create([
            'user_id' => $user->id,
            'payment_method_id' => $method->id,
            'amount' => 80,
            'reference' => 'DON-1',
            'status' => 'completed',
        ]);

        // Accesos.
        $user->createToken('otro-dispositivo');
        $user->passkeys()->create([
            'name' => 'Teléfono',
            'credential_id' => 'cred-1',
            'credential' => [],
        ]);
        DB::table('sessions')->insert([
            'id' => 'sesion-1',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x']);

        $this->deleteJson('/api/account', ['password' => 'password'], $this->auth())
            ->assertNoContent();

        // Datos personales.
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
        $this->assertDatabaseCount('profiles', 0);
        Storage::disk('public')->assertMissing('avatars/ana.jpg');
        foreach (['card_captures', 'card_quiz_states', 'quiz_attempts', 'point_movements', 'reward_redemptions', 'personal_access_tokens', 'passkeys', 'sessions', 'password_reset_tokens'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id, 'model_type' => User::class]);

        // Registros fiscales: se conservan sin usuario.
        $this->assertDatabaseHas('ticket_orders', ['id' => $order->id, 'user_id' => null, 'seller_id' => $seller->id, 'total' => 100]);
        $this->assertModelExists($ticket);
        $this->assertDatabaseHas('donations', ['id' => $donation->id, 'user_id' => null, 'amount' => 80]);

        // El catálogo no se toca.
        $this->assertModelExists($card);
        $this->assertModelExists($reward);
        $this->assertModelExists($seller);
    }

    public function test_token_no_longer_works_after_deletion(): void
    {
        $this->deleteJson('/api/account', ['password' => 'password'], $this->auth())
            ->assertNoContent();

        // Sanctum guarda en memoria el usuario de la petición anterior.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/profile', $this->auth())->assertUnauthorized();
    }

    public function test_public_deletion_page_works_without_signing_in(): void
    {
        $this->get('/eliminar-cuenta')
            ->assertOk()
            ->assertSee('Eliminar tu cuenta de ZooApp')
            ->assertSee(config('legal.contact_email'));
    }

    private function createCard(): Card
    {
        $category = SpeciesCategory::create(['name' => 'Aves', 'is_active' => true]);
        $species = Species::create([
            'species_category_id' => $category->id,
            'common_name' => 'Quetzal',
            'scientific_name' => 'Pharomachrus mocinno',
            'slug' => 'quetzal',
            'is_active' => true,
        ]);

        return Card::create([
            'species_id' => $species->id,
            'name' => 'Quetzal Dorado',
            'rarity' => 'rara',
            'model_file' => 'cards/9/models/quetzal.glb',
            'generated_image' => 'cards/9/quetzal.png',
            'astucia' => 60,
            'rapidez' => 70,
            'fuerza' => 40,
            'is_active' => true,
        ]);
    }
}
