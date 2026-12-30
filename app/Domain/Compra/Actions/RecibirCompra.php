<?php

namespace App\Domain\Compra\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Compra\Enums\EstadoCompra;
use App\Domain\Compra\Models\Compra;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Services\LibroDeInventario;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** La mercadería llegó: entra el stock y el costo de cada producto pasa a ser el promedio ponderado. */
class RecibirCompra
{
    public function __construct(private readonly LibroDeInventario $libro) {}

    public function ejecutar(Compra $compra, Administrador $actor): Compra
    {
        return DB::transaction(function () use ($compra, $actor): Compra {
            $compra = Compra::query()->lockForUpdate()->with('items')->findOrFail($compra->id);

            if ($compra->estado !== EstadoCompra::Borrador) {
                throw new ReglaDeNegocioException("La compra {$compra->numero} ya no está en borrador.");
            }

            if ($compra->items->isEmpty()) {
                throw new ReglaDeNegocioException('Agrega al menos un producto antes de recibir la compra.');
            }

            $productos = $this->libro->bloquear($compra->items->pluck('producto_id')->all());

            foreach ($compra->items->sortBy('producto_id') as $item) {
                $producto = $productos[$item->producto_id];
                $producto->costo = self::costoPromedio($producto->stock, (string) $producto->costo, $item->cantidad, (string) $item->costo_unitario);
                $producto->save();

                $this->libro->registrar($producto->id, TipoMovimiento::Compra, $item->cantidad, $actor, $compra->numero, costoUnitario: (string) $item->costo_unitario);
            }

            $compra->update(['estado' => EstadoCompra::Recibida, 'recibida_en' => now()]);

            return $compra;
        });
    }

    /** `(stock × costo + entrada × costo de compra) / total`, redondeado a centavos. */
    public static function costoPromedio(int $stock, string $costo, int $entrada, string $costoEntrada): string
    {
        // Sin stock previo, o sin costo conocido, no hay nada que promediar.
        if ($stock <= 0 || bccomp($costo, '0', 2) === 0) {
            return bcadd($costoEntrada, '0', 2);
        }

        $valor = bcadd(bcmul((string) $stock, $costo, 4), bcmul((string) $entrada, $costoEntrada, 4), 4);

        // bcdiv trunca: medio centavo de más lo convierte en redondeo comercial.
        return bcadd(bcdiv($valor, (string) ($stock + $entrada), 6), '0.005', 2);
    }
}
