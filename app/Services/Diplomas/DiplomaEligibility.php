<?php

namespace App\Services\Diplomas;

use App\Models\DiplomaSetting;
use App\Models\Donation;
use App\Models\Level;
use App\Models\User;

/**
 * Si un visitante puede descargar el diploma, y por qué.
 *
 * Es el único lugar que decide la elegibilidad: la usan el estado de la API,
 * la descarga del PDF y su texto.
 */
final class DiplomaEligibility
{
    public const REASON_LEVEL = 'level';

    public const REASON_DONATION = 'donation';

    /**
     * @param  list<string>  $reasons  Condiciones cumplidas (REASON_*), vacía si no es elegible.
     */
    private function __construct(
        public readonly DiplomaSetting $setting,
        public readonly ?Level $requiredLevel,
        public readonly ?Level $currentLevel,
        public readonly ?float $requiredDonation,
        public readonly float $donatedTotal,
        public readonly array $reasons,
    ) {}

    public static function for(User $user): self
    {
        $setting = DiplomaSetting::current()->loadMissing('level');
        $requiredLevel = $setting->level;
        $currentLevel = $user->level_id ? Level::query()->find($user->level_id) : null;
        $requiredDonation = $setting->min_donation_amount !== null
            ? (float) $setting->min_donation_amount
            : null;

        // Solo cuentan las donaciones completadas: las de la app quedan pendientes
        // hasta que haya pasarela de pago.
        $donatedTotal = (float) Donation::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->sum('amount');

        $reasons = [];

        // Los niveles nunca bajan, así que basta con comparar el nivel actual.
        if ($requiredLevel && $currentLevel && $currentLevel->min_points >= $requiredLevel->min_points) {
            $reasons[] = self::REASON_LEVEL;
        }

        if ($requiredDonation !== null && $donatedTotal >= $requiredDonation) {
            $reasons[] = self::REASON_DONATION;
        }

        return new self($setting, $requiredLevel, $currentLevel, $requiredDonation, $donatedTotal, $reasons);
    }

    public function enabled(): bool
    {
        return $this->setting->is_enabled;
    }

    public function eligible(): bool
    {
        return $this->enabled() && $this->reasons !== [];
    }
}
