<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Configuración del diploma de reconocimiento (una sola fila).
 *
 * Basta con cumplir una de las dos condiciones: tener al menos el nivel
 * `level_id` o haber donado en total al menos `min_donation_amount`.
 * Una condición en null no cuenta.
 */
class DiplomaSetting extends Model
{
    /** Nivel predeterminado al crear la configuración. */
    public const DEFAULT_LEVEL = 'Oro';

    /** Total donado predeterminado (MXN) al crear la configuración. */
    public const DEFAULT_MIN_DONATION = 1000;

    /** Igual que el default de la columna, para que una fila recién creada lo tenga. */
    protected $attributes = [
        'is_enabled' => true,
    ];

    protected $fillable = [
        'is_enabled',
        'level_id',
        'min_donation_amount',
        'signer_name',
        'signer_title',
        'letterhead_path',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'min_donation_amount' => 'decimal:2',
        ];
    }

    /**
     * La configuración (se crea si aún no existe).
     */
    public static function current(): self
    {
        return self::query()->orderBy('id')->first()
            ?? self::create([
                'level_id' => Level::query()->where('name', self::DEFAULT_LEVEL)->value('id'),
                'min_donation_amount' => self::DEFAULT_MIN_DONATION,
            ]);
    }

    /**
     * @return BelongsTo<Level, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }
}
