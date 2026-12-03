<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $start_at
 * @property Carbon|null $end_at
 * @property bool $is_featured
 * @property bool $is_active
 */
class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'start_at',
        'end_at',
        'zoo_zone_id',
        'image',
        'capacity',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'capacity' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ZooZone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(
            ZooZone::class,
            'zoo_zone_id'
        );
    }
}
