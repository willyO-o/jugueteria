<?php

namespace App\Domain\Inventario\Models;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Inventario\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Fila inmutable del libro de inventario. Sólo la crea `LibroDeInventario`. */
class MovimientoInventario extends Model
{
    protected $table = 'movimiento_inventario';

    protected $fillable = [
        'producto_id', 'administrador_id', 'tipo', 'cantidad', 'stock_anterior', 'stock_nuevo',
        'costo_unitario', 'documento', 'nota',
    ];

    protected $casts = [
        'tipo' => TipoMovimiento::class,
        'cantidad' => 'integer',
        'stock_anterior' => 'integer',
        'stock_nuevo' => 'integer',
        'costo_unitario' => 'decimal:2',
    ];

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** @return BelongsTo<Administrador, $this> */
    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Administrador::class);
    }
}
