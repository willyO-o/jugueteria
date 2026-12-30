<?php

namespace App\Domain\Pedido\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Services\LibroDeInventario;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Models\Pedido;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** El pedido pasa a ser una venta: sale el stock y queda fijado el costo de lo vendido. */
class ConfirmarPedido
{
    public function __construct(private readonly LibroDeInventario $libro) {}

    public function ejecutar(Pedido $pedido, Administrador $actor): Pedido
    {
        return DB::transaction(function () use ($pedido, $actor): Pedido {
            $pedido = Pedido::query()->lockForUpdate()->with('items')->findOrFail($pedido->id);

            if ($pedido->estado !== EstadoPedido::Pendiente) {
                throw new ReglaDeNegocioException("El pedido {$pedido->numero} ya no está pendiente.");
            }

            $productos = $this->libro->bloquear($pedido->items->pluck('producto_id')->all());
            $costoTotal = '0.00';

            foreach ($pedido->items->sortBy('producto_id') as $item) {
                $costo = (string) $productos[$item->producto_id]->costo;
                $costoTotal = bcadd($costoTotal, bcmul($costo, (string) $item->cantidad, 2), 2);

                $item->update(['costo_unitario' => $costo]);
                $this->libro->registrar($item->producto_id, TipoMovimiento::Venta, -$item->cantidad, $actor, $pedido->numero);
            }

            $pedido->update(['estado' => EstadoPedido::Confirmado, 'costo_total' => $costoTotal, 'vendido_en' => now()]);

            return $pedido;
        });
    }
}
