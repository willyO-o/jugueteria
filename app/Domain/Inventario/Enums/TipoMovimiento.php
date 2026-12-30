<?php

namespace App\Domain\Inventario\Enums;

enum TipoMovimiento: string
{
    case StockInicial = 'stock_inicial';
    case Compra = 'compra';
    case AnulacionCompra = 'anulacion_compra';
    case Venta = 'venta';
    case AnulacionVenta = 'anulacion_venta';
    case AjusteEntrada = 'ajuste_entrada';
    case AjusteSalida = 'ajuste_salida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::StockInicial => 'Stock inicial',
            self::Compra => 'Compra',
            self::AnulacionCompra => 'Compra anulada',
            self::Venta => 'Venta',
            self::AnulacionVenta => 'Venta anulada',
            self::AjusteEntrada => 'Ajuste de entrada',
            self::AjusteSalida => 'Ajuste de salida',
        };
    }
}
