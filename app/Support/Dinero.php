<?php

namespace App\Support;

use NumberFormatter;

/**
 * Formateo de importes en bolivianos para la interfaz.
 *
 * Los montos se guardan como `decimal(10,2)` y se operan con `bcmath` (ver
 * `.ai/rules/database.md`); esta clase es **sólo presentación**: convierte
 * `189.90` en `Bs 189,90`. Bolivia usa punto para los miles y coma para los
 * decimales, al revés que el formato por defecto de PHP.
 */
class Dinero
{
    public const SIMBOLO = 'Bs';

    /** `189.9` → `Bs 189,90`. */
    public static function bob(string|float|int|null $monto, bool $conSimbolo = true): string
    {
        $numero = number_format((float) ($monto ?? 0), 2, ',', '.');

        return $conSimbolo ? self::SIMBOLO.' '.$numero : $numero;
    }

    /**
     * Igual que {@see self::bob()} pero devuelve `null` cuando no hay importe,
     * para poder pintar un guion en vez de `Bs 0,00` (un precio de oferta vacío
     * no es un precio de cero).
     */
    public static function bobOpcional(string|float|int|null $monto): ?string
    {
        if ($monto === null || $monto === '') {
            return null;
        }

        return self::bob($monto);
    }

    /**
     * Monto en letras, como lo llevan las proformas y facturas bolivianas: `1234.5` → `Mil doscientos treinta y
     * cuatro 50/100 Bolivianos`. Usa `NumberFormatter` (extensión intl); sin ella devuelve `null` y el
     * documento simplemente no muestra la línea.
     */
    public static function literal(string|float|int|null $monto): ?string
    {
        if (! class_exists(NumberFormatter::class)) {
            return null;
        }

        $centavos = (int) round(((float) ($monto ?? 0)) * 100);
        $palabras = (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format(intdiv($centavos, 100));

        if ($palabras === false) {
            return null;
        }

        return mb_strtoupper(mb_substr($palabras, 0, 1)).mb_substr($palabras, 1)
            .' '.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT).'/100 Bolivianos';
    }
}
