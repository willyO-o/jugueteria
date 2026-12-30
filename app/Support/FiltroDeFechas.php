<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Convierte las fechas `Y-m-d` de un filtro de listado en los límites de un RANGO sobre una columna de fecha y
 * hora (`>= 'Y-m-d 00:00:00'`, `<= 'Y-m-d 23:59:59'`). Se filtra así, y no con `whereDate()`/`DATE(columna)`,
 * porque una función sobre la columna impide usar su índice. Una fecha inventada en la URL no rompe nada: se
 * ignora (`null`).
 */
final class FiltroDeFechas
{
    /** Primer instante del día, o `null` si no es una fecha `Y-m-d` real. */
    public static function inicio(?string $valor): ?string
    {
        $fecha = self::parsear($valor);

        return $fecha === null ? null : $fecha->format('Y-m-d').' 00:00:00';
    }

    /** Último instante del día, o `null` si no es una fecha `Y-m-d` real. */
    public static function fin(?string $valor): ?string
    {
        $fecha = self::parsear($valor);

        return $fecha === null ? null : $fecha->format('Y-m-d').' 23:59:59';
    }

    private static function parsear(?string $valor): ?DateTimeImmutable
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor ? $fecha : null;
    }
}
