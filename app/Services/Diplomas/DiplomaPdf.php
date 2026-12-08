<?php

namespace App\Services\Diplomas;

use App\Models\DiplomaSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;

/**
 * Genera el PDF del diploma (vista resources/views/pdf/diploma.blade.php).
 */
final class DiplomaPdf
{
    public const FILENAME = 'diploma-zoologico.pdf';

    /**
     * @param  list<string>  $reasons  Condiciones cumplidas (DiplomaEligibility::REASON_*).
     */
    public function render(
        string $name,
        array $reasons,
        ?string $levelName,
        DiplomaSetting $setting,
        ?CarbonInterface $date = null,
    ): string {
        $date ??= now();

        return Pdf::loadView('pdf.diploma', [
            'name' => $name,
            'reason' => $this->reasonText($reasons, $levelName),
            'date' => $date->locale('es')->translatedFormat('j \d\e F \d\e Y'),
            'signerName' => $setting->signer_name,
            'signerTitle' => $setting->signer_title,
            'logo' => $this->logo(),
        ])
            ->setPaper('letter', 'landscape')
            // Solo los glifos usados: sin esto la fuente completa pesa casi 1 MB.
            ->setOption('isFontSubsettingEnabled', true)
            ->output();
    }

    /**
     * @param  list<string>  $reasons
     */
    private function reasonText(array $reasons, ?string $levelName): string
    {
        $level = in_array(DiplomaEligibility::REASON_LEVEL, $reasons, true) && $levelName
            ? "por alcanzar el nivel {$levelName} como visitante explorador"
            : null;
        $donation = in_array(DiplomaEligibility::REASON_DONATION, $reasons, true)
            ? 'por su generoso apoyo a la conservación de la fauna'
            : null;

        return match (true) {
            $level !== null && $donation !== null => "{$level} y {$donation}",
            $level !== null => $level,
            $donation !== null => $donation,
            default => 'por su compromiso con la conservación de la fauna',
        };
    }

    /**
     * Logo como data URI: dompdf no necesita leer archivos ni la red.
     */
    private function logo(): ?string
    {
        $path = public_path('images/zooapp-logo.png');

        return is_file($path)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path))
            : null;
    }
}
