<?php

namespace App\Exceptions;

use App\Http\Resources\Tickets\ScannedTicketResource;
use App\Models\Ticket;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Boleto que no da acceso. Laravel llama a render() y responde con el formato
 * { success, message, data } de la API, tanto en el panel como en la app.
 */
class TicketScanException extends Exception
{
    private function __construct(
        string $message,
        private readonly string $reason,
        private readonly ?Ticket $ticket = null,
        private readonly int $status = 409
    ) {
        parent::__construct($message);
    }

    public static function notFound(): self
    {
        return new self('Este código no es un boleto del zoológico.', 'not_found', status: 404);
    }

    public static function alreadyUsed(Ticket $ticket): self
    {
        return new self('Este boleto ya fue usado.', 'already_used', $ticket);
    }

    public static function notPaid(Ticket $ticket): self
    {
        return new self('Este boleto no está pagado.', 'not_paid', $ticket);
    }

    public static function notActive(Ticket $ticket): self
    {
        return new self('Este boleto está cancelado o ya no es válido.', 'not_active', $ticket);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'data' => [
                'reason' => $this->reason,
                'ticket' => $this->ticket ? new ScannedTicketResource($this->ticket) : null,
            ],
        ], $this->status);
    }

    /**
     * Un boleto rechazado es parte de la operación normal: no se escribe en el log.
     */
    public function report(): bool
    {
        return true;
    }
}
