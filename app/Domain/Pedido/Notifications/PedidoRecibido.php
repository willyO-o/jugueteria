<?php

namespace App\Domain\Pedido\Notifications;

use App\Domain\Pedido\Models\Pedido;
use App\Support\Dinero;
use Illuminate\Notifications\Notification;

/** Aviso en la campanita del panel: entró un pedido por la tienda en línea. */
class PedidoRecibido extends Notification
{
    public function __construct(private readonly Pedido $pedido) {}

    /** @return list<string> */
    public function via(object $notificable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notificable): array
    {
        return [
            'tipo' => 'order',
            'titulo' => "Nuevo pedido {$this->pedido->numero}",
            'cuerpo' => "{$this->pedido->nombre_cliente} · ".Dinero::bob($this->pedido->total),
            'url' => route('admin.pedidos.show', $this->pedido, false),
        ];
    }
}
