<?php

namespace App\Domain\Inventario\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Models\MovimientoInventario;
use App\Domain\Inventario\Services\LibroDeInventario;
use Illuminate\Support\Facades\DB;

/** Corrige el stock a la cantidad CONTADA en el estante. La diferencia queda como ajuste, con su motivo. */
class AjustarStock
{
    public function __construct(private readonly LibroDeInventario $libro) {}

    public function ejecutar(Producto $producto, int $contado, string $motivo, Administrador $actor): ?MovimientoInventario
    {
        return DB::transaction(function () use ($producto, $contado, $motivo, $actor): ?MovimientoInventario {
            $actual = (int) Producto::query()->whereKey($producto->id)->lockForUpdate()->value('stock');
            $diferencia = $contado - $actual;

            return $this->libro->registrar(
                $producto->id,
                $diferencia > 0 ? TipoMovimiento::AjusteEntrada : TipoMovimiento::AjusteSalida,
                $diferencia,
                $actor,
                nota: $motivo,
            );
        });
    }
}
