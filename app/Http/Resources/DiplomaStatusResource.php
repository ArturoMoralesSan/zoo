<?php

namespace App\Http\Resources;

use App\Services\Diplomas\DiplomaEligibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property DiplomaEligibility $resource
 */
class DiplomaStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->resource;

        return [
            /** El zoológico ofrece el diploma. Si es false, no muestres la opción. */
            'enabled' => $status->enabled(),
            /** Puede descargarlo ya (cumple al menos una condición). */
            'eligible' => $status->eligible(),
            /**
             * Condiciones que cumple: `level`, `donation` o ambas.
             *
             * @var list<'level'|'donation'>
             */
            'reasons' => $status->reasons,
            'level' => [
                /** Nivel mínimo que da el diploma, o null si el nivel no cuenta. */
                'required' => $status->requiredLevel?->name,
                /** Nivel actual del visitante. */
                'current' => $status->currentLevel?->name,
                'reached' => in_array(DiplomaEligibility::REASON_LEVEL, $status->reasons, true),
            ],
            'donations' => [
                /** Total donado mínimo en MXN, o null si las donaciones no cuentan. */
                'required' => $status->requiredDonation,
                /** Total de sus donaciones completadas, en MXN. */
                'total' => $status->donatedTotal,
                'reached' => in_array(DiplomaEligibility::REASON_DONATION, $status->reasons, true),
            ],
        ];
    }
}
