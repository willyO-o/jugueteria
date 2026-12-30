<?php

namespace App\Domain\Pedido\Support;

use App\Domain\Pedido\Enums\MetodoEntrega;
use App\Domain\Pedido\Models\Pedido;
use App\Support\Dinero;

/** Texto con el que el cliente abre la conversación de WhatsApp después de pedir. */
final class MensajeDePedido
{
    /** Más líneas harían un enlace demasiado largo para algunos teléfonos. */
    private const LINEAS_MAXIMAS = 15;

    public static function paraLaTienda(Pedido $pedido): string
    {
        $lineas = $pedido->items->take(self::LINEAS_MAXIMAS)
            ->map(fn ($item) => "• {$item->cantidad} x {$item->nombre} — ".Dinero::bob($item->subtotal));

        if ($pedido->items->count() > self::LINEAS_MAXIMAS) {
            $lineas->push('• y '.($pedido->items->count() - self::LINEAS_MAXIMAS).' productos más');
        }

        $entrega = $pedido->metodo_entrega === MetodoEntrega::EnvioPorPagar
            ? "Envío por pagar a {$pedido->ciudad}"
            : "Entrega a coordinar en {$pedido->ciudad}";

        return implode("\n", array_filter([
            "¡Hola! Hice el pedido *{$pedido->numero}*:",
            '',
            ...$lineas,
            '',
            '*Total: '.Dinero::bob($pedido->total).'*',
            $entrega.($pedido->direccion ? " ({$pedido->direccion})" : ''),
            "A nombre de: {$pedido->nombre_cliente}",
            $pedido->nota_cliente ? "Nota: {$pedido->nota_cliente}" : null,
            '',
            '¿Cómo puedo pagar?',
        ], fn (?string $linea) => $linea !== null));
    }
}
