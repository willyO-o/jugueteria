<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Guarda una imagen subida en el disco público, ya en WebP y con tamaño máximo. */
class GuardaImagen
{
    public function __construct(private readonly ConvierteImagenWebp $conversor) {}

    /** @return string ruta relativa al disco `public` */
    public function guardar(UploadedFile $archivo, string $carpeta, int $ladoMaximo = 1600): string
    {
        ['contenido' => $contenido, 'extension' => $extension] = $this->conversor->convertir($archivo, $ladoMaximo);
        $ruta = $carpeta.'/'.Str::uuid().'.'.$extension;

        Storage::disk('public')->put($ruta, $contenido);

        return $ruta;
    }

    public function borrar(?string $ruta): void
    {
        if (filled($ruta) && ! Str::startsWith($ruta, ['/', 'http://', 'https://'])) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
