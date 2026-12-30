<?php

namespace App\Domain\Pedido\Models;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Pedido\Enums\CanalVenta;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Enums\MetodoEntrega;
use App\Domain\Tienda\Enums\Departamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pedido o venta (el mismo documento). Es venta desde que tiene `vendido_en`: el stock ya salió. */
class Pedido extends Model
{
    protected $table = 'pedido';

    protected $fillable = [
        'numero', 'token', 'cliente_id', 'administrador_id', 'canal', 'estado',
        'estado_pago', 'metodo_entrega', 'nombre_cliente', 'telefono_cliente', 'ciudad', 'departamento',
        'direccion', 'transportadora', 'numero_guia', 'subtotal', 'descuento', 'costo_envio',
        'total', 'monto_pagado', 'costo_total', 'nota_cliente', 'nota_interna', 'motivo_cancelacion',
        'vendido_en', 'entregado_en', 'cancelado_en',
    ];

    protected $casts = [
        'canal' => CanalVenta::class,
        'estado' => EstadoPedido::class,
        'estado_pago' => EstadoPago::class,
        'metodo_entrega' => MetodoEntrega::class,
        'departamento' => Departamento::class,
        'vendido_en' => 'datetime',
        'entregado_en' => 'datetime',
        'cancelado_en' => 'datetime',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'costo_envio' => 'decimal:2',
        'total' => 'decimal:2',
        'monto_pagado' => 'decimal:2',
        'costo_total' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'numero';
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<Administrador, $this> */
    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Administrador::class);
    }

    /** @return HasMany<PedidoItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    /** @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->latest('id');
    }

    /** @param  Builder<self>  $consulta */
    public function scopeVendidos(Builder $consulta): void
    {
        $consulta->whereNotNull('vendido_en')->where('estado', '!=', EstadoPedido::Cancelado->value);
    }

    /** Lo que falta cobrar. */
    public function saldo(): string
    {
        return bcsub((string) $this->total, (string) $this->monto_pagado, 2);
    }

    /** Lo que quedó de la venta después del costo. El envío no cuenta: es del transporte. */
    public function ganancia(): string
    {
        return bcsub(bcsub((string) $this->subtotal, (string) $this->descuento, 2), (string) $this->costo_total, 2);
    }
}
