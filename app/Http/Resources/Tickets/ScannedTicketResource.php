<?php

namespace App\Http\Resources\Tickets;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lo que ve quien escanea: el boleto y la venta de la que salió.
 *
 * @mixin Ticket
 */
class ScannedTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sale = $this->order?->tickets;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'type' => [
                'id' => $this->ticket_type_id,
                'name' => $this->ticketType?->name,
            ],
            'folio' => $this->order?->folio,
            'paid_at' => $this->order?->paid_at?->toIso8601String(),
            'used_at' => $this->used_at?->toIso8601String(),
            'validated_by' => $this->validatedBy?->name,
            // null: venta de taquilla sin cuenta de la app.
            'customer' => $this->order?->user?->name,
            'sale' => [
                'total' => $sale?->count() ?? 0,
                'used' => $sale?->where('status', 'used')->count() ?? 0,
                'types' => $sale
                    ?->groupBy('ticket_type_id')
                    ->map(fn ($tickets) => [
                        'name' => $tickets->first()?->ticketType?->name,
                        'count' => $tickets->count(),
                    ])
                    ->values() ?? [],
            ],
        ];
    }
}
