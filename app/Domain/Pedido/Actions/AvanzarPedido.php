<?php

namespace App\Domain\Pedido\Actions;

use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Models\Pedido;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Mueve un pedido confirmado por su recorrido de entrega y guarda los datos del envío. */
class AvanzarPedido
{
    /** @param  array{transportadora?: string|null, numero_guia?: string|null}  $envio */
    public function ejecutar(Pedido $pedido, EstadoPedido $destino, array $envio = []): Pedido
    {
        return DB::transaction(function () use ($pedido, $destino, $envio): Pedido {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);

            if (! in_array($destino, $pedido->estado->siguientes(), true)) {
                throw new ReglaDeNegocioException("Un pedido «{$pedido->estado->etiqueta()}» no puede pasar a «{$destino->etiqueta()}».");
            }

            $pedido->fill(array_filter($envio, filled(...)));
            $pedido->estado = $destino;

            if ($destino === EstadoPedido::Entregado) {
                $pedido->entregado_en = now();
            }

            $pedido->save();

            return $pedido;
        });
    }
}
