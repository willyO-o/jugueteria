<?php

namespace App\Domain\Catalogo\Enums;

enum EstadoRegistro: string
{
    case Activo = 'ACTIVO';
    case Inactivo = 'INACTIVO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Inactivo => 'Inactivo',
        };
    }
}
