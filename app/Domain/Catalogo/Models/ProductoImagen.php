<?php

namespace App\Domain\Catalogo\Models;

use App\Support\Concerns\ResuelveRutaPublica;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoImagen extends Model
{
    use ResuelveRutaPublica;

    protected $table = 'producto_imagen';

    protected $fillable = [
        'producto_id', 'imagen', 'orden',
    ];

    protected $casts = [
        'orden' => 'integer',
    ];

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** @return Attribute<string|null, never> */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->imagen));
    }
}
