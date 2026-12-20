<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\ScanTicketRequest;
use App\Http\Resources\Tickets\ScannedTicketResource;
use App\Models\User;
use App\Services\Tickets\TicketGate;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Quemador de boletos del panel (Taquilla → Control de acceso).
 */
class TicketScannerController extends Controller
{
    public function __construct(private readonly TicketGate $gate) {}

    public function index(): Response
    {
        return Inertia::render('admin/ticket-scanner/Index');
    }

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
