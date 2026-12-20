<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $used_at
 */
class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_order_id',
        'ticket_order_item_id',
        'ticket_type_id',
        'qr_token',
        'status',
        'used_at',
        'validated_by',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TicketOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(
            TicketOrder::class,
            'ticket_order_id'
        );
    }

    /**
     * @return BelongsTo<TicketOrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(
            TicketOrderItem::class,
            'ticket_order_item_id'
        );
    }

    /**
     * @return BelongsTo<TicketType, $this>
     */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'validated_by'
        );
    }
}
