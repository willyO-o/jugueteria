<?php

namespace App\Http\Resources\Admin;

use App\Domain\Pedido\Enums\EstadoRegistroPago;
use App\Domain\Pedido\Models\Pedido;
use App\Support\Celular;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pedido o venta para el panel: cabecera en los listados y, con las relaciones cargadas, el detalle. La ganancia
 * sólo viaja a quien tiene `productos.costos`.
 *
 * @mixin Pedido
 */
class PedidoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'canal' => $this->canal->value,
            'canalLabel' => $this->canal->etiqueta(),
            'estado' => $this->estado->value,
            'estadoLabel' => $this->estado->etiqueta(),
            'estadoTono' => $this->estado->tono(),
            'pago' => $this->estado_pago->value,
            'pagoLabel' => $this->estado_pago->etiqueta(),
            'pagoTono' => $this->estado_pago->tono(),
            'entrega' => $this->metodo_entrega->value,
            'entregaLabel' => $this->metodo_entrega->etiqueta(),
            'cliente' => $this->nombre_cliente,
            'telefono' => $this->telefono_cliente,
            'ciudad' => $this->ciudad,
            'departamento' => $this->departamento?->value,
            'departamentoLabel' => $this->departamento?->etiqueta(),
            'direccion' => $this->direccion,
            'transportadora' => $this->transportadora,
            'guia' => $this->numero_guia,
            'subtotal' => $this->subtotal,
            'descuento' => $this->descuento,
            'costoEnvio' => $this->costo_envio,
            'total' => $this->total,
            'pagado' => $this->monto_pagado,
            'saldo' => $this->saldo(),
            'unidades' => (int) ($this->unidades ?? 0),
            'notaCliente' => $this->nota_cliente,
            'notaInterna' => $this->nota_interna,
            'motivoCancelacion' => $this->motivo_cancelacion,
            'creadoEn' => $this->created_at?->format('d/m/Y H:i'),
            'vendidoEn' => $this->vendido_en?->format('d/m/Y H:i'),
            'entregadoEn' => $this->entregado_en?->format('d/m/Y H:i'),
            'canceladoEn' => $this->cancelado_en?->format('d/m/Y H:i'),
            $this->mergeWhen($this->estado->esVenta() && (bool) $request->user('admin')?->can('productos.costos'), fn () => ['ganancia' => $this->ganancia()]),
            'autor' => $this->administrador_id === null ? null : $this->whenLoaded('administrador', fn () => $this->administrador?->nombre),
            'whatsappUrl' => $this->telefono_cliente === null ? null : Celular::enlaceWhatsapp($this->telefono_cliente, "Hola {$this->nombre_cliente}, te escribimos por tu pedido {$this->numero}."),
            'siguientes' => array_map(fn ($e) => ['value' => $e->value, 'label' => $e->etiqueta()], $this->estado->siguientes()),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'productoId' => $i->producto_id,
                'nombre' => $i->nombre,
                'codigo' => $i->codigo,
                'cantidad' => $i->cantidad,
                'precio' => $i->precio_unitario,
                'subtotal' => $i->subtotal,
                'stock' => $i->producto->stock,
                'imagenUrl' => $i->producto->portada?->url,
            ])->all()),
            'pagos' => $this->whenLoaded('pagos', fn () => $this->pagos->map(fn ($p) => [
                'id' => $p->id,
                'metodo' => $p->metodo->etiqueta(),
                'monto' => $p->monto,
                'referencia' => $p->referencia,
                'anulado' => $p->estado === EstadoRegistroPago::Anulado,
                'fecha' => $p->created_at->format('d/m/Y H:i'),
                'autor' => $p->administrador_id === null ? null : $p->administrador?->nombre,
            ])->all()),
        ];
    }
}
