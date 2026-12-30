<?php

namespace App\Domain\Compra\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Compra\Enums\EstadoCompra;
use App\Domain\Compra\Models\Compra;
use App\Domain\Tienda\Services\Numerador;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Crea o edita una compra en borrador. No toca el inventario: eso lo hace {@see RecibirCompra}. */
class GuardarCompra
{
    public function __construct(private readonly Numerador $numerador) {}

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<array{producto_id: int, cantidad: int, costo_unitario: string}>  $items
     */
    public function ejecutar(array $datos, array $items, Administrador $actor, ?Compra $compra = null): Compra
    {
        return DB::transaction(function () use ($datos, $items, $actor, $compra): Compra {
            if ($compra === null) {
                $compra = new Compra(['numero' => $this->numerador->siguiente(Numerador::COMPRA), 'administrador_id' => $actor->id]);
            } else {
                $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id);

                if ($compra->estado !== EstadoCompra::Borrador) {
                    throw new ReglaDeNegocioException("La compra {$compra->numero} ya fue {$this->enMinuscula($compra)}: no se puede editar.");
                }
            }

            $total = '0.00';
            $lineas = [];

            foreach ($items as $item) {
                $subtotal = bcmul((string) $item['costo_unitario'], (string) $item['cantidad'], 2);
                $total = bcadd($total, $subtotal, 2);
                $lineas[] = [...$item, 'subtotal' => $subtotal];
            }

            $compra->fill([...$datos, 'total' => $total])->save();
            $compra->items()->delete();
            $compra->items()->createMany($lineas);

            return $compra;
        });
    }

    private function enMinuscula(Compra $compra): string
    {
        return mb_strtolower($compra->estado->etiqueta());
    }
}
