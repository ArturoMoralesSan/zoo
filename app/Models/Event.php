<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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
     * Eventos que aún no terminan. Única definición de "terminado": con `end_at`, al pasar
     * esa hora; sin `end_at`, al terminar el día de su inicio.
     *
     * @param  Builder<self>  $query
     */
    public function scopeNotEnded(Builder $query, ?CarbonInterface $now = null): void
    {
        $now ??= now();

        $query->where(function (Builder $query) use ($now) {
            $query->where('end_at', '>=', $now)
                ->orWhere(function (Builder $query) use ($now) {
                    $query->whereNull('end_at')
                        ->where('start_at', '>=', $now->copy()->startOfDay());
                });
        });
    }

    /**
     * Lo contrario de notEnded().
     *
     * @param  Builder<self>  $query
     */
    public function scopeEnded(Builder $query, ?CarbonInterface $now = null): void
    {
        $now ??= now();

        $query->where(function (Builder $query) use ($now) {
            $query->where('end_at', '<', $now)
                ->orWhere(function (Builder $query) use ($now) {
                    $query->whereNull('end_at')
                        ->where('start_at', '<', $now->copy()->startOfDay());
                });
        });
    }

    public function hasEnded(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return $this->end_at !== null
            ? $this->end_at->lt($now)
            : $this->start_at->lt($now->copy()->startOfDay());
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
