<?php

namespace App\Support;

use App\Domain\Tienda\Models\Empresa;
use Illuminate\Support\Str;

/**
 * Metadatos de una página pública: prop `seoMeta`. `app.blade.php` los pinta en el HTML inicial (WhatsApp y Facebook
 * no ejecutan JavaScript) y `SeoHead.vue` los mantiene al navegar.
 */
class MetaPublica
{
    /** @return array{titulo: string, descripcion: string, imagen: ?string, tipo: string, noindex: bool} */
    public static function para(string $titulo, ?string $descripcion = null, ?string $imagen = null, string $tipo = 'website', bool $noindex = false): array
    {
        $empresa = Empresa::actual();
        $marca = $empresa->nombre_comercial ?: (string) config('app.name');
        $imagen ??= $empresa->logo_url;

        return [
            'titulo' => Str::contains($titulo, $marca) ? $titulo : "{$titulo} | {$marca}",
            'descripcion' => Str::limit(Str::squish($descripcion ?: (string) $empresa->meta_descripcion), 157, '…'),
            'imagen' => $imagen === null ? null : url($imagen),
            'tipo' => $tipo,
            'noindex' => $noindex,
        ];
    }
}
