<?php

namespace App\Domain\Catalogo\Models;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Support\Concerns\ResuelveRutaPublica;
use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Categoría del catálogo. El árbol no tiene límite práctico de niveles; `ruta` guarda el camino de ids desde la raíz. */
class Categoria extends Model
{
    /** @use HasFactory<CategoriaFactory> */
    use HasFactory;

    use ResuelveRutaPublica;

    protected $table = 'categoria';

    protected $fillable = [
        'categoria_padre_id', 'nombre', 'slug', 'descripcion', 'imagen', 'nivel',
        'ruta', 'orden', 'estado',
    ];

    protected $casts = [
        'estado' => EstadoRegistro::class,
        'nivel' => 'integer',
        'orden' => 'integer',
    ];

    protected static function newFactory(): CategoriaFactory
    {
        return CategoriaFactory::new();
    }

    /** @return BelongsTo<self, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'categoria_padre_id');
    }

    /** @return HasMany<self, $this> */
    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'categoria_padre_id');
    }

    /** @return HasMany<Producto, $this> */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    /** @return Attribute<string|null, never> */
    protected function imagenUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->imagen));
    }
}
