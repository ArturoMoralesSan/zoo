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

    public function test_lists_active_events_that_have_not_ended(): void
    {
        $this->event('Después', ['start_at' => now()->addDays(5)]);
        $this->event('Destacado', ['start_at' => now()->addDay(), 'is_featured' => true]);
        $this->event('En curso', ['start_at' => now()->subDay(), 'end_at' => now()->addHour()]);
        $this->event('Hoy sin fin', ['start_at' => now()->subHours(3)]);
        $this->event('Terminado', ['start_at' => now()->subDays(2), 'end_at' => now()->subDay()]);
        $this->event('Ayer sin fin', ['start_at' => now()->subDay()]);
        $this->event('Inactivo', ['is_active' => false]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson(route('api.events.index'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.events.*.name', [
                'En curso',
                'Hoy sin fin',
                'Destacado',
                'Después',
            ])
            ->assertJsonStructure(['data' => ['events' => [[
                'id', 'name', 'slug', 'description', 'type', 'start_at', 'end_at',
                'image', 'capacity', 'zone',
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
            ->assertJsonPath('data.featured_events.0.end_at', null);
    }
}
