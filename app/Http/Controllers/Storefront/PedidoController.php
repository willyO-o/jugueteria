<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Pedido\Actions\CrearPedidoWeb;
use App\Domain\Pedido\Models\Pedido;
use App\Domain\Pedido\Support\MensajeDePedido;
use App\Domain\Tienda\Models\Empresa;
use App\Domain\Tienda\Services\Carrito;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PedidoWebRequest;
use App\Support\Celular;
use App\Support\Dinero;
use App\Support\MetaPublica;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Cierra el carrito como pedido y muestra su resumen, desde donde se sigue por WhatsApp. */
class PedidoController extends Controller
{
    public function store(PedidoWebRequest $request, Carrito $carrito, CrearPedidoWeb $crear): RedirectResponse
    {
        $detalle = $carrito->detalle();

        // Algo se agotó o cambió: que el cliente lo vea antes de pedir.
        if ($detalle['avisos'] !== [] || $detalle['lineas'] === []) {
            return redirect()->route('storefront.carrito')->with('error', $detalle['avisos'][0] ?? 'Tu carrito está vacío.');
        }

        $pedido = $crear->ejecutar($request->validated(), $carrito->cantidades());
        $carrito->vaciar();

        return redirect()->route('storefront.pedido', $pedido->token);
    }

    public function show(string $token): Response
    {
        $pedido = Pedido::query()->with('items')->where('token', $token)->firstOrFail();

        return Inertia::render('Storefront/Pedido', [
            'seoMeta' => MetaPublica::para("Pedido {$pedido->numero}", noindex: true),
            'pedido' => [
                'numero' => $pedido->numero,
                'estado' => $pedido->estado->value,
                'estadoLabel' => $pedido->estado->etiqueta(),
                'nombre' => $pedido->nombre_cliente,
                'entrega' => $pedido->metodo_entrega->etiqueta(),
                'entregaTipo' => $pedido->metodo_entrega->value,
                'ciudad' => $pedido->ciudad,
                'transportadora' => $pedido->transportadora,
                'guia' => $pedido->numero_guia,
                'subtotal' => Dinero::bob($pedido->subtotal),
                'descuento' => (float) $pedido->descuento > 0 ? Dinero::bob($pedido->descuento) : null,
                'costoEnvio' => (float) $pedido->costo_envio > 0 ? Dinero::bob($pedido->costo_envio) : null,
                'total' => Dinero::bob($pedido->total),
                'pagado' => (float) $pedido->monto_pagado > 0 ? Dinero::bob($pedido->monto_pagado) : null,
                'saldo' => Dinero::bob($pedido->saldo()),
                'items' => $pedido->items->map(fn ($i) => ['nombre' => $i->nombre, 'cantidad' => $i->cantidad, 'subtotal' => Dinero::bob($i->subtotal)])->all(),
            ],
            'whatsappUrl' => Celular::enlaceWhatsapp(Empresa::actual()->whatsapp, MensajeDePedido::paraLaTienda($pedido)),
        ]);
    }
}
