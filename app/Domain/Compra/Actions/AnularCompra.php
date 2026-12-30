<?php

namespace App\Domain\Compra\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Compra\Enums\EstadoCompra;
use App\Domain\Compra\Models\Compra;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Services\LibroDeInventario;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Anula una compra. Si ya se había recibido, saca del stock lo que entró (falla si ya se vendió parte). El costo
 * promedio no se recalcula hacia atrás: se corrige en la ficha del producto si hace falta.
 */
class AnularCompra
{
    public function __construct(private readonly LibroDeInventario $libro) {}

    public function ejecutar(Compra $compra, Administrador $actor): Compra
    {
        return DB::transaction(function () use ($compra, $actor): Compra {
            $compra = Compra::query()->lockForUpdate()->with('items')->findOrFail($compra->id);

            if ($compra->estado === EstadoCompra::Anulada) {
                throw new ReglaDeNegocioException("La compra {$compra->numero} ya estaba anulada.");
            }

            if ($compra->estado === EstadoCompra::Recibida) {
                $this->libro->bloquear($compra->items->pluck('producto_id')->all());

                foreach ($compra->items->sortBy('producto_id') as $item) {
                    $this->libro->registrar($item->producto_id, TipoMovimiento::AnulacionCompra, -$item->cantidad, $actor, $compra->numero, costoUnitario: (string) $item->costo_unitario);
                }
            }

            $compra->update(['estado' => EstadoCompra::Anulada, 'anulada_en' => now()]);

            return $compra;
        });
    }
}
