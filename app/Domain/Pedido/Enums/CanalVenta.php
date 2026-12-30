<?php

namespace App\Domain\Pedido\Enums;

enum CanalVenta: string
{
    case Web = 'web';
    case Whatsapp = 'whatsapp';
    case Mostrador = 'mostrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Web => 'Tienda en línea',
            self::Whatsapp => 'WhatsApp',
            self::Mostrador => 'Mostrador',
        };
    }
}
