<?php

namespace App\Domain\Pedido\Enums;

/**
 * Recorrido de un pedido. `PENDIENTE` todavía no toca el inventario: el stock sale al confirmar. El avance puede
 * saltar pasos (confirmado → entregado), pero nunca retrocede; para deshacer se cancela.
 */
enum EstadoPedido: string
{
    case Pendiente = 'PENDIENTE';
    case Confirmado = 'CONFIRMADO';
    case Preparando = 'PREPARANDO';
    case EnCamino = 'EN_CAMINO';
    case Entregado = 'ENTREGADO';
    case Cancelado = 'CANCELADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Confirmado => 'Confirmado',
            self::Preparando => 'Preparando',
            self::EnCamino => 'En camino',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Tono de `AdminBadge`. */
    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Confirmado, self::Preparando => 'info',
            self::EnCamino => 'primary',
            self::Entregado => 'success',
            self::Cancelado => 'danger',
        };
    }

    /**
     * Estados a los que puede avanzar un pedido YA confirmado (de pendiente sólo se sale confirmando o cancelando).
     *
     * @return list<self>
     */
    public function siguientes(): array
    {
        return match ($this) {
            self::Confirmado => [self::Preparando, self::EnCamino, self::Entregado],
            self::Preparando => [self::EnCamino, self::Entregado],
            self::EnCamino => [self::Entregado],
            default => [],
        };
    }

    /** El stock ya salió por este pedido. */
    public function esVenta(): bool
    {
        return ! in_array($this, [self::Pendiente, self::Cancelado], true);
    }
}
