<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * A dónde se puede mandar a alguien de la tienda después de iniciar sesión o registrarse.
 * Sólo rutas propias de la tienda: nunca un enlace externo (`//otro-sitio`, `https://…`) y nunca
 * el panel (`/admin`): la URL «pendiente» de la sesión puede venir de haber intentado abrir el
 * panel sin sesión, y mandar a un cliente ahí lo dejaría en el login del panel.
 */
final class DestinoSeguro
{
    public static function desde(mixed $ruta): ?string
    {
        if (! is_string($ruta) || ! str_starts_with($ruta, '/') || str_starts_with($ruta, '//') || str_contains($ruta, '\\')) {
            return null;
        }

        $camino = parse_url($ruta, PHP_URL_PATH) ?: '/';

        if ($camino === '/admin' || str_starts_with($camino, '/admin/')) {
            return null;
        }

        return $ruta;
    }

    /** Toma (y consume) la URL que la persona intentaba abrir antes de que le pidieran iniciar sesión. */
    public static function pendiente(Request $request): ?string
    {
        $url = $request->session()->pull('url.intended');

        if (! is_string($url)) {
            return null;
        }

        $partes = parse_url($url);
        if (($partes['host'] ?? null) !== $request->getHost()) {
            return null;
        }

        return self::desde(($partes['path'] ?? '/').(isset($partes['query']) ? '?'.$partes['query'] : ''));
    }
}
