<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\ScanTicketRequest;
use App\Http\Resources\Tickets\ScannedTicketResource;
use App\Models\User;
use App\Services\Tickets\TicketGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Control de acceso
 */
class TicketScannerController extends Controller
{
    public function __construct(private readonly TicketGate $gate) {}

    /**
     * Acceso al quemador de boletos
     *
     * La app muestra el quemador solo si `can_validate` es `true` (permiso `tickets.validate`:
     * SuperAdmin, admin y taquilla). A los demás les responde `false`.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'can_validate' => (bool) $request->user()?->can(TicketGate::PERMISSION),
            ],
        ]);
    }

    /**
     * Quemar un boleto
     *
     * Marca el boleto como usado; no vuelve a dar acceso. Con `preview: true` solo lo revisa.
     * `data.ticket` trae el tipo de boleto (`type.name`), el cliente (`customer`, null en ventas
     * sin cuenta) y la venta completa (`sale`: cuántos boletos son, cuántos usados y de qué tipos).
     *
     * **Errores** (`{ success: false, message, data: { reason, ticket } }`):
     *
     * | Estado | `reason` | Cuándo |
     * |---|---|---|
     * | 403 | — | La cuenta no tiene permiso |
     * | 404 | `not_found` | El QR no es de un boleto |
     * | 409 | `already_used` | Ya se usó (`used_at` y `validated_by` dicen cuándo y quién) |
     * | 409 | `not_paid` | La orden no está pagada |
     * | 409 | `not_active` | Cancelado o reembolsado |
     */
    public function store(ScanTicketRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = (string) $request->validated('qr_token');

        $ticket = $request->boolean('preview')
            ? $this->gate->check($token)
            : $this->gate->redeem($user, $token);

        return response()->json([
            'success' => true,
            'data' => ['ticket' => new ScannedTicketResource($ticket)],
        ]);
    }
}
