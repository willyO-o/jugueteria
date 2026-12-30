<?php

namespace App\Domain\Compra\Models;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Compra\Enums\EstadoCompra;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Compra a un proveedor. En BORRADOR se edita y no toca nada; al recibirla entra el stock y se recalcula el costo. */
class Compra extends Model
{
    protected $table = 'compra';

    protected $fillable = [
        'numero', 'proveedor_id', 'administrador_id', 'fecha', 'numero_documento', 'estado',
        'total', 'nota', 'recibida_en', 'anulada_en',
    ];

    protected $casts = [
        'fecha' => 'date',
        'estado' => EstadoCompra::class,
        'recibida_en' => 'datetime',
        'anulada_en' => 'datetime',
        'total' => 'decimal:2',
    ];

    /** @return BelongsTo<Proveedor, $this> */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /** @return BelongsTo<Administrador, $this> */
    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Administrador::class);
    }

    /** @return HasMany<CompraItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }
}
