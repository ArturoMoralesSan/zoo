<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aclara que los puntos por boletos y donaciones se ganan en el zoológico:
 * la app no los vende ni los recibe por ahora, y muestra estos textos tal cual.
 *
 * Solo cambia los textos originales de los seeders; lo editado en el panel
 * se queda como está.
 */
return new class extends Migration
{
    /** Nombre anterior y nuevo, por tipo de regla. */
    private const RULE_NAMES = [
        'ticket_purchase' => ['Compra de boleto', 'Compra de boleto en taquilla'],
        'donation' => ['Donación', 'Donación en el zoológico'],
    ];

    /** Mensaje anterior y nuevo de Navidad, tortugas marinas y verano. */
    private const MODE_MESSAGES = [
        [
            'Regala una visita: cada boleto da el doble de puntos. Las cartas comunes y raras también dan más, y cada donación para el cuidado de los animales suma el doble.',
            'Regala una visita: cada compra de boletos en taquilla da el doble de puntos si muestras tu código QR. Las cartas comunes y raras también dan más, y las donaciones en el zoológico desde $50 suman el doble.',
        ],
        [
            'Ayúdanos a proteger a las tortugas marinas: cada donación da el triple de puntos y las charlas de conservación valen el doble. Las cartas raras también dan un poco más.',
            'Ayúdanos a proteger a las tortugas marinas: cada donación en el zoológico desde $50 da el triple de puntos si muestras tu código QR, y las charlas de conservación valen el doble. Las cartas raras también dan un poco más.',
        ],
        [
            'Ven a explorar el zoológico estas vacaciones: los boletos dan más puntos y las cartas comunes y raras también. Es un buen momento para empezar tu colección.',
            'Ven a explorar el zoológico estas vacaciones: cada compra de boletos en taquilla da más puntos si muestras tu código QR, y las cartas comunes y raras también dan más. Es un buen momento para empezar tu colección.',
        ],
    ];

    public function up(): void
    {
        foreach (self::RULE_NAMES as $type => [$old, $new]) {
            $this->renameRule($type, $old, $new);
        }

        foreach (self::MODE_MESSAGES as [$old, $new]) {
            $this->replaceMessage($old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::RULE_NAMES as $type => [$old, $new]) {
            $this->renameRule($type, $new, $old);
        }

        foreach (self::MODE_MESSAGES as [$old, $new]) {
            $this->replaceMessage($new, $old);
        }
    }

    private function renameRule(string $type, string $from, string $to): void
    {
        DB::table('point_rules')
            ->where('type', $type)
            ->where('name', $from)
            ->update(['name' => $to]);
    }

    private function replaceMessage(string $from, string $to): void
    {
        DB::table('point_modes')
            ->where('public_message', $from)
            ->update(['public_message' => $to]);
    }
};
