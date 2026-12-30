<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Slug a partir de un nombre, con sufijo numérico si ya lo usa otra fila de la misma tabla. */
final class SlugUnico
{
    /** @param  class-string<Model>  $modelo */
    public static function para(string $modelo, string $nombre, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre) ?: 'item';
        $slug = $base;

        for ($n = 2; $modelo::query()->where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
