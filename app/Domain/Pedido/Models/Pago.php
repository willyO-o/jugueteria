<?php

namespace App\Domain\Pedido\Models;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Pedido\Enums\EstadoRegistroPago;
use App\Domain\Pedido\Enums\MetodoPago;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pago';

    protected $fillable = [
        'pedido_id', 'administrador_id', 'metodo', 'monto', 'referencia', 'estado',
        'anulado_en',
    ];

    protected $casts = [
        'metodo' => MetodoPago::class,
        'estado' => EstadoRegistroPago::class,
        'anulado_en' => 'datetime',
        'monto' => 'decimal:2',
    ];

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** @return BelongsTo<Administrador, $this> */
    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Administrador::class);
    }
}
