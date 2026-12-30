<?php

namespace App\Domain\Tienda\Enums;

/**
 * Los 9 departamentos de Bolivia. Valor guardado en snake_case; `etiqueta()` da el nombre oficial.
 */
enum Departamento: string
{
    case LaPaz = 'la_paz';
    case SantaCruz = 'santa_cruz';
    case Cochabamba = 'cochabamba';
    case Oruro = 'oruro';
    case Potosi = 'potosi';
    case Chuquisaca = 'chuquisaca';
    case Tarija = 'tarija';
    case Beni = 'beni';
    case Pando = 'pando';

    public function etiqueta(): string
    {
        return match ($this) {
            self::LaPaz => 'La Paz',
            self::SantaCruz => 'Santa Cruz',
            self::Cochabamba => 'Cochabamba',
            self::Oruro => 'Oruro',
            self::Potosi => 'Potosí',
            self::Chuquisaca => 'Chuquisaca',
            self::Tarija => 'Tarija',
            self::Beni => 'Beni',
            self::Pando => 'Pando',
        };
    }

    /** Sigla con que se escribe el lugar de expedición de un CI («1234567 LP»). */
    public function abreviatura(): string
    {
        return match ($this) {
            self::LaPaz => 'LP',
            self::SantaCruz => 'SC',
            self::Cochabamba => 'CB',
            self::Oruro => 'OR',
            self::Potosi => 'PT',
            self::Chuquisaca => 'CH',
            self::Tarija => 'TJ',
            self::Beni => 'BE',
            self::Pando => 'PD',
        };
    }
}
