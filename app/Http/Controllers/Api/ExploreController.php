<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * @tags Explorar
 */
class ExploreController extends Controller
{
    /**
     * Inicio de Explorar
     *
     * Hasta 5 eventos activos marcados como destacados, por fecha de inicio.
     *
     * @response array{success: true, data: array{featured_events: list<EventResource>}}
     */
    public function index(): JsonResponse
    {
        $events = Event::query()
            ->with('zone:id,name')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('start_at')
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
     * Todos los eventos
     *
     * Los eventos activos que aún no terminan (destacados o no), del más próximo al más
     * lejano, con el mismo formato que `featured_events` de Explorar. Un evento sin
     * `end_at` se lista hasta que termina el día de su inicio.
     *
     * @response array{success: true, data: array{events: list<EventResource>}}
     */
    public function events(): JsonResponse
    {
        $now = now();

        $events = Event::query()
            ->with('zone:id,name')
            ->where('is_active', true)
            ->where(function (Builder $query) use ($now) {
                $query->where('end_at', '>=', $now)
                    ->orWhere(function (Builder $query) use ($now) {
                        $query->whereNull('end_at')
                            ->where('start_at', '>=', $now->copy()->startOfDay());
                    });
            })
            ->orderBy('start_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'events' => EventResource::collection($events)->resolve(),
            ],
        ]);
    }
}
