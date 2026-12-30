<?php

namespace App\Domain\Pedido\Enums;

enum EstadoRegistroPago: string
{
    case Registrado = 'REGISTRADO';
    case Anulado = 'ANULADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Registrado => 'Registrado',
            self::Anulado => 'Anulado',
        };
    }
}
