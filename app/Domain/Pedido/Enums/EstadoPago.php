<?php

namespace App\Domain\Pedido\Enums;

enum EstadoPago: string
{
    case Pendiente = 'PENDIENTE';
    case Parcial = 'PARCIAL';
    case Pagado = 'PAGADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Sin pagar',
            self::Parcial => 'Pago parcial',
            self::Pagado => 'Pagado',
        };
    }

    /** Tono de `AdminBadge`. */
    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Parcial => 'info',
            self::Pagado => 'success',
        };
    }

    /** El estado que corresponde a un total y lo pagado hasta ahora. */
    public static function segun(string $total, string $pagado): self
    {
        return match (true) {
            bccomp($pagado, $total, 2) >= 0 => self::Pagado,
            bccomp($pagado, '0', 2) > 0 => self::Parcial,
            default => self::Pendiente,
        };
    }
}
