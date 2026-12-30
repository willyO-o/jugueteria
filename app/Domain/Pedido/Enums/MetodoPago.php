<?php

namespace App\Domain\Pedido\Enums;

enum MetodoPago: string
{
    case Efectivo = 'efectivo';
    case Qr = 'qr';
    case Transferencia = 'transferencia';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Qr => 'QR',
            self::Transferencia => 'Transferencia',
        };
    }
}
