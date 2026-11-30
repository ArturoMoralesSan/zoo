<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * @tags Boletos
 */
class PaymentStatusController extends Controller
{
    /**
     * Estado de compras y donaciones
     *
     * Dice qué opciones de pago debe mostrar la app. Hoy ambas están en `false`: mientras el
     * zoo no apruebe una pasarela de pago, la app solo muestra precios (`GET /tickets/types`)
     * y oculta comprar y donar, cuyos endpoints responden 503.
     *
     * `mode` indica qué pasa con lo que se compra o dona. Hoy siempre es `pending`: no hay
     * pasarela de pago, así que la compra o donación se registra como pendiente, sin cobro, sin
     * boletos activos y sin puntos (es demostrativa y la app debe avisarlo). Cuando el zoo dé
     * una pasarela será `online`.
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'tickets_enabled' => (bool) config('app.ticket_sales_enabled'),
                'donations_enabled' => (bool) config('app.donations_enabled'),
                // Pasará a 'online' al conectar la pasarela de pago del zoo.
                /** @var 'pending'|'online' */
                'mode' => 'pending',
            ],
        ]);
    }
}
