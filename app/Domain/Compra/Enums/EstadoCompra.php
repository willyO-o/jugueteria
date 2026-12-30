<?php

namespace App\Domain\Compra\Enums;

enum EstadoCompra: string
{
    case Borrador = 'BORRADOR';
    case Recibida = 'RECIBIDA';
    case Anulada = 'ANULADA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Recibida => 'Recibida',
            self::Anulada => 'Anulada',
        };
    }
}
