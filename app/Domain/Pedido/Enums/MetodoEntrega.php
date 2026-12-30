<?php

namespace App\Domain\Pedido\Enums;

enum MetodoEntrega: string
{
    case Coordinada = 'coordinada';
    case EnvioPorPagar = 'envio_por_pagar';
    case EnTienda = 'en_tienda';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Coordinada => 'Entrega a coordinar',
            self::EnvioPorPagar => 'Envío por pagar',
            self::EnTienda => 'Entregado en tienda',
        };
    }
}
