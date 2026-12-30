<?php

namespace App\Support\Concerns;

use Illuminate\Support\Str;

/**
 * Resuelve una ruta guardada en la base de datos a una URL pública utilizable en
 * el frontend. Las rutas ya absolutas (assets del repo `/images/...` o URLs
 * externas) se devuelven tal cual; el resto se asume una ruta del disco `public`
 * y se sirve como URL **relativa** `/storage/...` (independiente del host).
 */
trait ResuelveRutaPublica
{
    protected function urlPublica(?string $ruta): ?string
    {
        if ($ruta === null || $ruta === '') {
            return null;
        }

        if (Str::startsWith($ruta, ['http://', 'https://', '/'])) {
            return $ruta;
        }

        return '/storage/'.ltrim($ruta, '/');
    }
}
