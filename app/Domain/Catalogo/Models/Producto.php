<?php

namespace App\Domain\Catalogo\Models;

use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Inventario\Models\MovimientoInventario;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Juguete en venta: un producto = un código y un stock (sin variantes, ver D-007).
 *
 * `stock` y `costo` no se asignan en masa: los cambia `LibroDeInventario` (y la recepción de compras).
 */
class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use HasFactory;

    protected $table = 'producto';

    protected $fillable = [
        'categoria_id', 'marca_id', 'nombre', 'slug', 'codigo', 'codigo_barras',
        'descripcion', 'precio', 'precio_oferta', 'stock_minimo', 'edad_desde', 'edad_hasta',
        'destacado', 'estado', 'publicado_en',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
        'precio_venta' => 'decimal:2',
        'costo' => 'decimal:2',
        'stock' => 'integer',
        'stock_minimo' => 'integer',
        'edad_desde' => 'integer',
        'edad_hasta' => 'integer',
        'destacado' => 'boolean',
        'estado' => EstadoProducto::class,
        'publicado_en' => 'datetime',
    ];

    protected static function newFactory(): ProductoFactory
    {
        return ProductoFactory::new();
    }

    protected static function booted(): void
    {
        static::saving(function (Producto $producto): void {
            $producto->precio_venta = $producto->precio_oferta ?? $producto->precio;
        });
    }

    /** @return BelongsTo<Categoria, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /** @return BelongsTo<Marca, $this> */
    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class);
    }

    /** @return HasMany<ProductoImagen, $this> */
    public function imagenes(): HasMany
    {
        return $this->hasMany(ProductoImagen::class)->orderBy('orden')->orderBy('id');
    }

    /**
     * La primera imagen. Es una relación aparte para que los listados carguen una fila por producto.
     *
     * @return HasOne<ProductoImagen, $this>
     */
    public function portada(): HasOne
    {
        return $this->hasOne(ProductoImagen::class)->where('orden', 0);
    }

    /** @return HasMany<MovimientoInventario, $this> */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class);
    }

    public function enOferta(): bool
    {
        return $this->precio_oferta !== null;
    }

    /** «3 a 6 años», «Desde 3 años», «Hasta 2 años» o null. */
    public function edadRecomendada(): ?string
    {
        return match (true) {
            $this->edad_desde !== null && $this->edad_hasta !== null => "{$this->edad_desde} a {$this->edad_hasta} años",
            $this->edad_desde === 0 => 'Todas las edades',
            $this->edad_desde !== null => 'Desde '.$this->edad_desde.($this->edad_desde === 1 ? ' año' : ' años'),
            $this->edad_hasta !== null => 'Hasta '.$this->edad_hasta.($this->edad_hasta === 1 ? ' año' : ' años'),
            default => null,
        };
    }
}
