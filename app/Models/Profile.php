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
        'city',
        'country',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
