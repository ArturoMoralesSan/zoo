<?php

namespace App\Services\Tickets;

use App\Exceptions\TicketScanException;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Control de acceso con boletos: cada boleto vale una sola vez. Quien escanea ve de qué
 * tipo es (Entrada, Aviario, Granja…). El panel y la app usan esta misma clase.
 */
class TicketGate
{
    public const PERMISSION = 'tickets.validate';

    /** Lo que muestra ScannedTicketResource. */
    private const DETAILS = [
        'ticketType:id,name',
        'validatedBy:id,name',
        'order.user:id,name',
        'order.tickets.ticketType:id,name',
    ];

    /**
     * Revisar un boleto sin usarlo.
     *
     * @throws TicketScanException
     */
    public function check(string $token): Ticket
    {
        return $this->validTicket($token, lock: false);
    }

    /**
     * Quemar el boleto: queda usado y no vuelve a dar acceso.
     *
     * El bloqueo de la fila evita que dos lectores acepten el mismo boleto a la vez.
     *
     * @throws TicketScanException
     */
    public function redeem(User $validator, string $token): Ticket
    {
        return DB::transaction(function () use ($validator, $token) {
            $ticket = $this->validTicket($token, lock: true);

            $ticket->update([
                'status' => 'used',
                'used_at' => now(),
                'validated_by' => $validator->id,
            ]);

            // De nuevo: la venta ya cuenta este boleto como usado.
            return $ticket->unsetRelation('order')->load(self::DETAILS);
        });
    }

    private function validTicket(string $token, bool $lock): Ticket
    {
        $ticket = Ticket::query()
            ->where('qr_token', Str::lower(trim($token)))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if (! $ticket) {
            throw TicketScanException::notFound();
        }

        $ticket->load(self::DETAILS);

        if ($ticket->status === 'used' || $ticket->used_at !== null) {
            throw TicketScanException::alreadyUsed($ticket);
        }

        if ($ticket->status === 'pending' || $ticket->order?->status === 'pending') {
            throw TicketScanException::notPaid($ticket);
        }

        if ($ticket->status !== 'active' || $ticket->order?->status !== 'paid') {
            throw TicketScanException::notActive($ticket);
        }

        return $ticket;
    }
}
