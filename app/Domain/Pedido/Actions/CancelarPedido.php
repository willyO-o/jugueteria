<?php

namespace App\Domain\Pedido\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Services\LibroDeInventario;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Models\Pedido;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Cancela un pedido o anula una venta. Si el stock ya había salido, vuelve al inventario. */
class CancelarPedido
{
    public function __construct(private readonly LibroDeInventario $libro) {}

    public function ejecutar(Pedido $pedido, string $motivo, Administrador $actor): Pedido
    {
        return DB::transaction(function () use ($pedido, $motivo, $actor): Pedido {
            $pedido = Pedido::query()->lockForUpdate()->with('items')->findOrFail($pedido->id);

            if ($pedido->estado === EstadoPedido::Cancelado) {
                throw new ReglaDeNegocioException("El pedido {$pedido->numero} ya estaba cancelado.");
            }

            // El dinero no desaparece solo: primero se anula el pago (cuando se devuelve) y luego el pedido.
            if (bccomp((string) $pedido->monto_pagado, '0', 2) > 0) {
                throw new ReglaDeNegocioException('Este pedido tiene pagos registrados. Devuelve el dinero y anula los pagos antes de cancelarlo.');
            }

            if ($pedido->estado->esVenta()) {
                $this->libro->bloquear($pedido->items->pluck('producto_id')->all());

                foreach ($pedido->items->sortBy('producto_id') as $item) {
                    $this->libro->registrar($item->producto_id, TipoMovimiento::AnulacionVenta, $item->cantidad, $actor, $pedido->numero, $motivo, (string) $item->costo_unitario);
                }
            }

            $pedido->update(['estado' => EstadoPedido::Cancelado, 'cancelado_en' => now(), 'motivo_cancelacion' => $motivo]);

            return $pedido;
        });
    }
}
