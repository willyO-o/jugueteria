<?php

namespace App\Domain\Pedido\Enums;

enum CiudadEntrega: string
{
    case LaPaz = 'la_paz';
    case ElAlto = 'el_alto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::LaPaz => 'La Paz',
            self::ElAlto => 'El Alto',
        };
    }
}
