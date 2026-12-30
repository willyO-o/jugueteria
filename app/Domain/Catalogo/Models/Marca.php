<?php

namespace App\Domain\Catalogo\Models;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Support\Concerns\ResuelveRutaPublica;
use Database\Factories\MarcaFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marca extends Model
{
    /** @use HasFactory<MarcaFactory> */
    use HasFactory;

    use ResuelveRutaPublica;

    protected $table = 'marca';

    protected $fillable = [
        'nombre', 'slug', 'logo', 'estado',
    ];

    protected $casts = [
        'estado' => EstadoRegistro::class,
    ];

    protected static function newFactory(): MarcaFactory
    {
        return MarcaFactory::new();
    }

    /** @return HasMany<Producto, $this> */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    /** @return Attribute<string|null, never> */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->logo));
    }
}
