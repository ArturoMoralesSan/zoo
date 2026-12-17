<?php

namespace App\Enums;

/**
 * Estado del envío del diploma impreso a domicilio.
 */
enum DiplomaShipmentStatus: string
{
    case Pending = 'pending';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Shipped => 'Enviado',
            self::Cancelled => 'Cancelado',
        };
    }
}
