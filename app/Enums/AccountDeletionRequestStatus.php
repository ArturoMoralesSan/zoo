<?php

namespace App\Enums;

/**
 * Estado de una solicitud de baja enviada desde la página pública.
 */
enum AccountDeletionRequestStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Completed => 'Atendida',
            self::Rejected => 'Rechazada',
        };
    }
}
