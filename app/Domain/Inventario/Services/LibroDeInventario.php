<?php

namespace App\Domain\Inventario\Services;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Models\MovimientoInventario;
use App\Support\ReglaDeNegocioException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ÚNICO punto por el que cambia `producto.stock`: bloquea el producto, comprueba que no quede negativo y deja una
 * fila en `movimiento_inventario`.
 */
class LibroDeInventario
{
    /** @param  int  $cantidad  con signo: positivo entra, negativo sale */
    public function registrar(
        int $productoId,
        TipoMovimiento $tipo,
        int $cantidad,
        ?Administrador $administrador = null,
        ?string $documento = null,
        ?string $nota = null,
        ?string $costoUnitario = null,
    ): ?MovimientoInventario {
        if ($cantidad === 0) {
            return null;
        }

        return DB::transaction(function () use ($productoId, $tipo, $cantidad, $administrador, $documento, $nota, $costoUnitario): MovimientoInventario {
            $producto = Producto::query()->lockForUpdate()->findOrFail($productoId);
            $anterior = $producto->stock;
            $nuevo = $anterior + $cantidad;

            if ($nuevo < 0) {
                throw new ReglaDeNegocioException("No hay stock suficiente de «{$producto->nombre}»: quedan {$anterior} y se necesitan ".abs($cantidad).'.');
            }

            $producto->stock = $nuevo;
            $producto->save();

            return MovimientoInventario::create([
                'producto_id' => $producto->id,
                'administrador_id' => $administrador?->id,
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'stock_anterior' => $anterior,
                'stock_nuevo' => $nuevo,
                'costo_unitario' => $costoUnitario ?? $producto->costo,
                'documento' => $documento,
                'nota' => $nota,
            ]);
        });
    }

    /**
     * Bloquea varios productos siempre en el mismo orden (por id), para que dos documentos simultáneos no se
     * interbloqueen. Se llama dentro de una transacción.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Producto> con el id del producto como clave
     */
    public function bloquear(array $ids): Collection
    {
        return Producto::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }
}
