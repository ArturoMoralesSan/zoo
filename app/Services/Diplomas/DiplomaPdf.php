<?php

namespace App\Services\Diplomas;

use App\Models\DiplomaSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

/**
 * Genera el PDF del diploma (vista resources/views/pdf/diploma.blade.php).
 */
final class DiplomaPdf
{
    public const FILENAME = 'diploma-zoologico.pdf';

    /** Espacio del membrete en pt: el ancho interior del marco y el alto de la franja (ver la vista). */
    private const LETTERHEAD_WIDTH = 722;

    private const LETTERHEAD_HEIGHT = 92;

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
            'letterhead' => $this->letterhead($setting),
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
     * Membrete como data URI, con el tamaño en pt que cabe en la franja superior
     * sin deformarse (dompdf no respeta bien max-width/max-height).
     *
     * @return array{src: string, width: float, height: float}|null
     */
    private function letterhead(DiplomaSetting $setting): ?array
    {
        $disk = Storage::disk('public');
        $path = $setting->letterhead_path;

        if (! $path || ! $disk->exists($path)) {
            return null;
        }

        $bytes = (string) $disk->get($path);
        $size = @getimagesizefromstring($bytes);

        if (! $size || ! in_array($size['mime'], ['image/png', 'image/jpeg'], true) || $size[0] < 1 || $size[1] < 1) {
            return null;
        }

        $scale = min(self::LETTERHEAD_WIDTH / $size[0], self::LETTERHEAD_HEIGHT / $size[1]);

        return [
            'src' => 'data:'.$size['mime'].';base64,'.base64_encode($bytes),
            'width' => round($size[0] * $scale, 2),
            'height' => round($size[1] * $scale, 2),
        ];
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
