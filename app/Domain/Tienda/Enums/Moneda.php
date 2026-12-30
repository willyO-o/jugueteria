<?php

namespace App\Domain\Tienda\Enums;

/**
 * Moneda de la tienda. Columna `empresa.moneda` (ISO 4217). Bolivia opera en BOB;
 * el enum deja lugar a más monedas sin migración.
 */
enum Moneda: string
{
    case Boliviano = 'BOB';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Boliviano => 'Boliviano (BOB)',
        };
    }

    public function simbolo(): string
    {
        return match ($this) {
            self::Boliviano => 'Bs',
        };
    }
}
