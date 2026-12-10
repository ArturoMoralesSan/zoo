<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function event(string $name, array $attributes = []): Event
    {
        return Event::create(array_merge([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'start_at' => now()->addDay(),
            'is_active' => true,
        ], $attributes));
    }

    public function test_requires_authentication(): void
    {
        $this->getJson(route('api.events.index'))->assertUnauthorized();
    }

    public function test_lists_upcoming_events_then_past_ones(): void
    {
        $this->event('Después', ['start_at' => now()->addDays(5)]);
        $this->event('Destacado', ['start_at' => now()->addDay(), 'is_featured' => true]);
        $this->event('En curso', ['start_at' => now()->subDay(), 'end_at' => now()->addHour()]);
        $this->event('Hoy sin fin', ['start_at' => now()->subHours(3)]);
        $this->event('Terminado', ['start_at' => now()->subDays(2), 'end_at' => now()->subDay()]);
        $this->event('Ayer sin fin', ['start_at' => now()->subDay()]);
        $this->event('Mes pasado', ['start_at' => now()->subMonth(), 'end_at' => now()->subMonth()->addHours(2)]);
        $this->event('Inactivo', ['is_active' => false]);

        Sanctum::actingAs(User::factory()->create());

        // Primero los que no terminan (del más próximo), luego los pasados (del más reciente).
        $this->getJson(route('api.events.index'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.events.*.name', [
                'En curso',
                'Hoy sin fin',
                'Destacado',
                'Después',
                'Ayer sin fin',
                'Terminado',
                'Mes pasado',
            ])
            ->assertJsonPath('data.events.*.is_past', [false, false, false, false, true, true, true])
            ->assertJsonStructure(['data' => ['events' => [[
                'id', 'name', 'slug', 'description', 'type', 'start_at', 'end_at',
                'image', 'capacity', 'is_featured', 'is_past', 'zone',
            ]]]]);
    }

    public function test_shows_one_active_event(): void
    {
        $event = $this->event('Taller', ['is_featured' => true, 'capacity' => 20]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson(route('api.events.show', $event))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Taller')
            ->assertJsonPath('data.capacity', 20)
            ->assertJsonPath('data.is_featured', true);
    }

    public function test_hides_inactive_events(): void
    {
        $event = $this->event('Oculto', ['is_active' => false]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson(route('api.events.show', $event))
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->getJson(route('api.events.show', 999))->assertNotFound();
    }

    public function test_explore_keeps_its_featured_events_shape(): void
    {
        $this->event('Destacado', ['is_featured' => true]);
        $this->event('Normal');

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/explore')
            ->assertOk()
            ->assertJsonCount(1, 'data.featured_events')
            ->assertJsonPath('data.featured_events.0.name', 'Destacado')
            ->assertJsonPath('data.featured_events.0.zone', null)
            ->assertJsonPath('data.featured_events.0.end_at', null)
            ->assertJsonPath('data.featured_events.0.is_past', false);
    }

    public function test_explore_hides_featured_events_that_ended(): void
    {
        $this->event('Próximo', ['is_featured' => true, 'start_at' => now()->addDays(2)]);
        $this->event('Hoy sin fin', ['is_featured' => true, 'start_at' => now()->subHours(2)]);
        $this->event('En curso', ['is_featured' => true, 'start_at' => now()->subDay(), 'end_at' => now()->addHour()]);
        $this->event('Terminado', ['is_featured' => true, 'start_at' => now()->subDays(3), 'end_at' => now()->subMinute()]);
        $this->event('Ayer sin fin', ['is_featured' => true, 'start_at' => now()->subDay()]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/explore')
            ->assertOk()
            ->assertJsonPath('data.featured_events.*.name', ['En curso', 'Hoy sin fin', 'Próximo']);
    }

    public function test_a_past_event_can_still_be_opened(): void
    {
        $event = $this->event('Terminado', ['start_at' => now()->subDays(3), 'end_at' => now()->subDay()]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson(route('api.events.show', $event))
            ->assertOk()
            ->assertJsonPath('data.is_past', true);
    }
}
