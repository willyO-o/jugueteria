<?php

namespace App\Domain\Pedido\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Enums\EstadoRegistroPago;
use App\Domain\Pedido\Enums\MetodoPago;
use App\Domain\Pedido\Models\Pago;
use App\Domain\Pedido\Models\Pedido;
use App\Support\Dinero;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Anota (o anula) un pago acordado por WhatsApp o cobrado en tienda. Admite adelantos. */
class RegistrarPago
{
    public function ejecutar(Pedido $pedido, MetodoPago $metodo, string $monto, ?string $referencia, Administrador $actor): Pago
    {
        return DB::transaction(function () use ($pedido, $metodo, $monto, $referencia, $actor): Pago {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado === EstadoPedido::Cancelado) {
                throw new ReglaDeNegocioException('No se puede cobrar un pedido cancelado.');
            }

            if (bccomp($monto, $pedido->saldo(), 2) > 0) {
                throw new ReglaDeNegocioException('El pago supera el saldo pendiente ('.Dinero::bob($pedido->saldo()).').');
            }

            $pago = $pedido->pagos()->create([
                'administrador_id' => $actor->id,
                'metodo' => $metodo,
                'monto' => $monto,
                'referencia' => $referencia,
                'estado' => EstadoRegistroPago::Registrado,
            ]);

            $this->recalcular($pedido);

            return $pago;
        });
    }

    public function anular(Pago $pago): void
    {
        DB::transaction(function () use ($pago): void {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pago->pedido_id);
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);

            if ($pago->estado === EstadoRegistroPago::Anulado) {
                throw new ReglaDeNegocioException('Ese pago ya estaba anulado.');
            }

            $pago->update(['estado' => EstadoRegistroPago::Anulado, 'anulado_en' => now()]);
            $this->recalcular($pedido);
        });
    }

    private function recalcular(Pedido $pedido): void
    {
        $pagado = bcadd((string) $pedido->pagos()->where('estado', EstadoRegistroPago::Registrado->value)->sum('monto'), '0', 2);

        $pedido->update([
            'monto_pagado' => $pagado,
            'estado_pago' => EstadoPago::segun((string) $pedido->total, $pagado),
        ]);
    }
}
