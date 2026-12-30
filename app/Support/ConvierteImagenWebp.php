<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Convierte una imagen subida a WebP antes de guardarla en disco.
 *
 * El hosting compartido no tiene margen para servir JPG/PNG de
 * varios MB en cada ficha de producto: WebP pesa entre 25% y 35% menos con
 * una calidad visual equivalente, y esa rebaja de peso no cuesta ninguna
 * consulta SQL ni proceso en segundo plano — se paga una sola vez, al subir.
 *
 * Si el archivo ya es WebP, o el servidor no puede decodificar el formato de
 * origen (GD sin soporte para AVIF, por ejemplo), se guarda tal cual llegó:
 * una subida nunca debe romperse por no poder optimizarla.
 */
class ConvierteImagenWebp
{
    private const CALIDAD = 82;

    /**
     * @return array{contenido: string, extension: string} el binario ya en
     *                                                     WebP (o el original sin tocar) y la extensión que le corresponde.
     */
    public function convertir(UploadedFile $archivo): array
    {
        $binario = file_get_contents($archivo->getRealPath());
        $extensionOriginal = strtolower($archivo->getClientOriginalExtension());

        if ($binario === false) {
            $binario = '';
        }

        if (! function_exists('imagewebp') || $extensionOriginal === 'webp') {
            return ['contenido' => $binario, 'extension' => $extensionOriginal ?: 'webp'];
        }

        $imagen = $binario === '' ? false : @imagecreatefromstring($binario);

        if ($imagen === false) {
            return ['contenido' => $binario, 'extension' => $extensionOriginal];
        }

        // Sin esto, un PNG con paleta indexada pierde la transparencia al
        // pasar a WebP: se vuelve un fondo negro sólido.
        imagepalettetotruecolor($imagen);
        imagealphablending($imagen, true);
        imagesavealpha($imagen, true);

        ob_start();
        $convertido = imagewebp($imagen, null, self::CALIDAD);
        $contenido = ob_get_clean();
        imagedestroy($imagen);

        if (! $convertido || ! is_string($contenido) || $contenido === '') {
            return ['contenido' => $binario, 'extension' => $extensionOriginal];
        }

        return ['contenido' => $contenido, 'extension' => 'webp'];
    }
}
