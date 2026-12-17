<?php

namespace App\Models;

use App\Enums\DiplomaShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Solicitud de envío del diploma impreso a domicilio. Guarda una copia de la
 * dirección del perfil al momento de pedirlo.
 *
 * @property int $id
 * @property int $user_id
 * @property string $recipient_name
 * @property string $address
 * @property string $postal_code
 * @property string|null $city
 * @property string|null $phone
 * @property DiplomaShipmentStatus $status
 * @property Carbon|null $shipped_at
 * @property string|null $tracking_number
 * @property string|null $notes
 * @property Carbon $created_at
 */
class DiplomaShipment extends Model
{
    protected $fillable = [
        'user_id',
        'recipient_name',
        'address',
        'postal_code',
        'city',
        'phone',
        'status',
        'shipped_at',
        'tracking_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => DiplomaShipmentStatus::class,
            'shipped_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
