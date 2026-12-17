<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property string|null $phone
 * @property Carbon|null $birth_date
 * @property string|null $avatar
 * @property string|null $address
 * @property string|null $postal_code
 * @property string|null $city
 * @property string|null $country
 */
class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'phone',
        'birth_date',
        'avatar',
        'address',
        'postal_code',
        'city',
        'country',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /**
     * Calle, número y colonia más el código postal: lo mínimo para enviar el diploma.
     */
    public function hasShippingAddress(): bool
    {
        return filled($this->address) && filled($this->postal_code);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
