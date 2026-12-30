<?php

namespace App\Domain\Pedido\Services;

use App\Domain\Catalogo\Models\Producto;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Models\Pedido;
use App\Support\ReglaDeNegocioException;

/** Escribe las líneas de un pedido y recalcula sus importes. Los precios salen siempre de la base de datos. */
class LineasDePedido
{
    /**
     * @param  array<int, int>  $cantidades  producto_id => cantidad
     */
    public function escribir(Pedido $pedido, array $cantidades): void
    {
        $productos = Producto::query()->whereKey(array_keys($cantidades))->get()->keyBy('id');
        // Al editar, una línea que ya estaba conserva el precio que se le ofreció al cliente.
        $preciosAcordados = $pedido->items()->pluck('precio_unitario', 'producto_id');

        $subtotal = '0.00';
        $lineas = [];

        foreach ($cantidades as $productoId => $cantidad) {
            $producto = $productos[$productoId] ?? throw new ReglaDeNegocioException('Uno de los productos ya no existe. Quítalo e inténtalo de nuevo.');
            $precio = (string) ($preciosAcordados[$productoId] ?? $producto->precio_venta);
            $importe = bcmul($precio, (string) $cantidad, 2);
            $subtotal = bcadd($subtotal, $importe, 2);

            $lineas[] = [
                'producto_id' => $producto->id,
                'nombre' => $producto->nombre,
                'codigo' => $producto->codigo,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'subtotal' => $importe,
            ];
        }

        $descuento = (string) ($pedido->descuento ?? '0');

        if (bccomp($descuento, $subtotal, 2) > 0) {
            throw new ReglaDeNegocioException('El descuento no puede ser mayor que el subtotal.');
        }

        $pedido->subtotal = $subtotal;
        $pedido->total = bcadd(bcsub($subtotal, $descuento, 2), (string) ($pedido->costo_envio ?? '0'), 2);

        if (bccomp((string) $pedido->total, (string) ($pedido->monto_pagado ?? '0'), 2) < 0) {
            throw new ReglaDeNegocioException('El total no puede ser menor que lo que el cliente ya pagó.');
        }

        $pedido->estado_pago = EstadoPago::segun((string) $pedido->total, (string) ($pedido->monto_pagado ?? '0'));
        $pedido->save();
        $pedido->items()->delete();
        $pedido->items()->createMany($lineas);
    }
}
