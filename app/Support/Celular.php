<?php

namespace App\Support;

/** Celulares bolivianos: 8 dígitos que empiezan en 6 o 7. Se guardan sin el 591. */
final class Celular
{
    public const REGLA = 'regex:/^[67]\d{7}$/';

    /** «+591 712-34567» → «71234567». */
    public static function normalizar(?string $valor): string
    {
        $digitos = preg_replace('/\D+/', '', (string) $valor) ?? '';

        return strlen($digitos) === 11 && str_starts_with($digitos, '591') ? substr($digitos, 3) : $digitos;
    }

    /** Enlace de WhatsApp con un mensaje ya escrito, o `null` si no hay número. */
    public static function enlaceWhatsapp(?string $numero, string $mensaje = ''): ?string
    {
        $digitos = self::normalizar($numero);

        if ($digitos === '') {
            return null;
        }

        return 'https://wa.me/'.(strlen($digitos) === 8 ? '591'.$digitos : $digitos)
            .($mensaje === '' ? '' : '?text='.rawurlencode($mensaje));
    }
}
