<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Points\PointsAwardResource;
use App\Models\Donation;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Donaciones
 */
class DonationController extends Controller
{
    /**
     * Listar las donaciones del usuario autenticado.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $donations = Donation::query()
            ->with([
                'paymentMethod:id,name,code',
            ])
            ->where('user_id', $user->id)
            ->latest()
            ->get([
                'id',
                'user_id',
                'payment_method_id',
                'amount',
                'reference',
                'status',
                'created_at',
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'donations' => $donations,
            ],
        ]);
    }

    /**
     * Mostrar una donación específica del usuario autenticado.
     */
    public function show(
        Request $request,
        Donation $donation
    ): JsonResponse {
        $user = $request->user();

        if ($donation->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para consultar esta donación.',
            ], 403);
        }

        $donation->load([
            'paymentMethod:id,name,code',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'donation' => $donation,
            ],
        ]);
    }

    /**
     * Donar
     *
     * Registra una donación desde la aplicación móvil. La aplicación solamente permite pago
     * con tarjeta. Todavía no hay pasarela de pago, así que la donación es demostrativa: queda
     * con `status: "pending"` y `points: null`. La app nunca aprueba un pago: las donaciones
     * pagadas se registran en el panel.
     *
     * Cuando exista la pasarela, al confirmarse el pago otorgará una vez los puntos de la regla "Donación" (`donation`), solo
     * si el monto es de al menos el mínimo configurado (50 MXN por defecto), con el mismo
     * formato de `data.points` que al ganar un duelo.
     *
     * Con `APP_DONATIONS_ENABLED` apagado responde 503 (`GET /payments/status` lo avisa antes).
     */
    public function store(Request $request): JsonResponse
    {
        if (! config('app.donations_enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Las donaciones desde la app no están disponibles.',
            ], 503);
        }

        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:99999999.99',
            ],
        ]);

        $user = $request->user();

        /**
         * Buscar el método de pago de tarjeta.
         */
        $paymentMethod = PaymentMethod::query()
            ->where('code', 'card')
            ->where('is_active', true)
            ->first();

        if (! $paymentMethod) {
            return response()->json([
                'success' => false,
                'message' => 'El pago con tarjeta no está disponible actualmente.',
            ], 422);
        }

        /**
         * Crear la donación.
         *
         * seller_id queda NULL porque la donación
         * proviene directamente de la aplicación.
         */
        // Sin pasarela de pago queda pendiente y sin puntos: la app no cobra.
        $donation = Donation::create([
            'user_id' => $user->id,
            'seller_id' => null,
            'payment_method_id' => $paymentMethod->id,
            'amount' => $validated['amount'],
            'reference' => null,
            'status' => 'pending',
        ]);

        $donation->load([
            'paymentMethod:id,name,code',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Donación registrada. El pago queda pendiente.',
            'data' => [
                'donation' => $donation,

                /**
                 * Siempre null: una donación pendiente no da puntos.
                 *
                 * @var PointsAwardResource|null
                 */
                'points' => null,
            ],
        ], 201);
    }
}
