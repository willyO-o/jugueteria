<?php

namespace App\Domain\Compra\Models;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use Database\Factories\ProveedorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    /** @use HasFactory<ProveedorFactory> */
    use HasFactory;

    protected $table = 'proveedor';

    protected $fillable = [
        'nombre', 'contacto', 'telefono', 'correo', 'nit', 'direccion',
        'nota', 'estado',
    ];

    protected $casts = [
        'estado' => EstadoRegistro::class,
    ];

    protected static function newFactory(): ProveedorFactory
    {
        return ProveedorFactory::new();
    }

    /** @return HasMany<Compra, $this> */
    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }
}
