<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

/**
 * @tags Explorar
 */
class ExploreController extends Controller
{
    /**
     * Inicio de Explorar
     *
     * Hasta 5 eventos activos marcados como destacados que aún no terminan, del más próximo
     * al más lejano. Un evento sin `end_at` sale hasta que termina el día de su inicio.
     *
     * @response array{success: true, data: array{featured_events: list<EventResource>}}
     */
    public function index(): JsonResponse
    {
        $events = Event::query()
            ->with('zone:id,name')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->notEnded()
            ->orderBy('start_at')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'featured_events' => EventResource::collection($events)->resolve(),
            ],
        ]);
    }

    /**
     * Detalle de un evento
     *
     * Un evento activo con el mismo formato que la lista. Responde 404 si no existe o si
     * el zoológico lo desactivó; un evento ya terminado sí se puede consultar.
     *
     * @response array{success: true, data: EventResource}
     * @response 404 array{success: false, message: string}
     */
    public function show(int $event): JsonResponse
    {
        $event = Event::query()
            ->with('zone:id,name')
            ->where('is_active', true)
            ->find($event);

        if (! $event) {
            return response()->json([
                'success' => false,
                'message' => 'El evento no existe o ya no está disponible.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new EventResource($event),
        ]);
    }

    /**
     * Todos los eventos
     *
     * Todos los eventos activos (destacados o no), con el mismo formato que `featured_events`
     * de Explorar. Primero los que aún no terminan, del más próximo al más lejano; después
     * los ya terminados, del más reciente al más antiguo, con `is_past: true`. Un evento sin
     * `end_at` cuenta como terminado al acabar el día de su inicio.
     *
     * @response array{success: true, data: array{events: list<EventResource>}}
     */
    public function events(): JsonResponse
    {
        $now = now();
        $base = fn () => Event::query()->with('zone:id,name')->where('is_active', true);

        // Dos consultas en vez de un ORDER BY con CASE: igual en MySQL y en SQLite.
        $events = $base()->notEnded($now)->orderBy('start_at')->orderBy('id')->get()
            ->concat($base()->ended($now)->orderByDesc('start_at')->orderByDesc('id')->get());

        return response()->json([
            'success' => true,
            'data' => [
                'events' => EventResource::collection($events)->resolve(),
            ],
        ]);
    }
}
