<?php

namespace App\Domain\Pedido\Queries;

use App\Domain\Pedido\Enums\CanalVenta;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Enums\EstadoRegistroPago;
use App\Domain\Pedido\Enums\MetodoPago;
use App\Domain\Pedido\Models\Pago;
use App\Domain\Pedido\Models\Pedido;
use App\Domain\Pedido\Models\PedidoItem;
use App\Support\FiltroDeFechas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Listados y totales de pedidos y ventas. Una venta es un pedido con `vendido_en` y sin cancelar. */
class PedidoQuery
{
    public const POR_PAGINA = 20;

    /**
     * @param  array<string, string|null>  $filtros  buscar, estado, pago, canal, desde, hasta (fecha del pedido)
     * @return Builder<Pedido>
     */
    public function pedidos(array $filtros): Builder
    {
        $estado = EstadoPedido::tryFrom((string) ($filtros['estado'] ?? ''));

        return $this->comunes(Pedido::query(), $filtros, 'created_at')
            ->withSum('items as unidades', 'cantidad')
            ->when($estado, fn (Builder $q) => $q->where('estado', $estado->value))
            ->orderByDesc('id');
    }

    /**
     * @param  array<string, string|null>  $filtros  buscar, pago, canal, desde, hasta (fecha de la venta)
     * @return Builder<Pedido>
     */
    public function ventas(array $filtros): Builder
    {
        return $this->comunes(Pedido::query()->vendidos(), $filtros, 'vendido_en');
    }

    /** @return array<string, int> cuántos hay en cada estado */
    public function porEstado(): array
    {
        return Pedido::query()->toBase()->select('estado', DB::raw('count(*) as total'))->groupBy('estado')->pluck('total', 'estado')
            ->map(fn ($total) => (int) $total)->all();
    }

    /**
     * @param  array<string, string|null>  $filtros
     * @return array{cantidad: int, total: string, cobrado: string, por_cobrar: string, ganancia: string}
     */
    public function resumenVentas(array $filtros): array
    {
        $fila = $this->ventas($filtros)->toBase()->select(DB::raw(
            'count(*) as cantidad, coalesce(sum(total), 0) as total, coalesce(sum(monto_pagado), 0) as cobrado,
             coalesce(sum(total - monto_pagado), 0) as por_cobrar, coalesce(sum(subtotal - descuento - costo_total), 0) as ganancia'
        ))->first();

        return [
            'cantidad' => (int) $fila->cantidad,
            'total' => (string) $fila->total,
            'cobrado' => (string) $fila->cobrado,
            'por_cobrar' => (string) $fila->por_cobrar,
            'ganancia' => (string) $fila->ganancia,
        ];
    }

    /**
     * Dinero que entró en el período, por método (según la fecha del pago, no la de la venta).
     *
     * @return list<array{metodo: string, monto: string}>
     */
    public function cobrosPorMetodo(?string $desde, ?string $hasta): array
    {
        $montos = Pago::query()->toBase()
            ->where('estado', EstadoRegistroPago::Registrado->value)
            ->when(FiltroDeFechas::inicio($desde), fn ($q, $f) => $q->where('created_at', '>=', $f))
            ->when(FiltroDeFechas::fin($hasta), fn ($q, $f) => $q->where('created_at', '<=', $f))
            ->select('metodo', DB::raw('sum(monto) as monto'))->groupBy('metodo')->pluck('monto', 'metodo');

        return array_map(fn (MetodoPago $m) => ['metodo' => $m->etiqueta(), 'monto' => (string) ($montos[$m->value] ?? '0')], MetodoPago::cases());
    }

    /**
     * Total vendido por día, con los días sin ventas en cero.
     *
     * @return list<array{fecha: string, total: float}>
     */
    public function ventasPorDia(int $dias): array
    {
        $inicio = now()->subDays($dias - 1)->startOfDay();
        $totales = Pedido::query()->vendidos()->toBase()->where('vendido_en', '>=', $inicio)
            ->select(DB::raw('date(vendido_en) as fecha'), DB::raw('sum(total) as total'))
            ->groupBy(DB::raw('date(vendido_en)'))->pluck('total', 'fecha');

        return array_map(function (int $n) use ($inicio, $totales): array {
            $dia = $inicio->copy()->addDays($n);

            return ['fecha' => $dia->format('d/m'), 'total' => (float) ($totales[$dia->format('Y-m-d')] ?? 0)];
        }, range(0, $dias - 1));
    }

    /** @return list<array{nombre: string, unidades: int, total: string}> */
    public function masVendidos(int $dias, int $limite): array
    {
        return PedidoItem::query()->toBase()
            ->join('pedido', 'pedido.id', '=', 'pedido_item.pedido_id')
            ->join('producto', 'producto.id', '=', 'pedido_item.producto_id')
            ->where('pedido.vendido_en', '>=', now()->subDays($dias)->startOfDay())
            ->where('pedido.estado', '!=', EstadoPedido::Cancelado->value)
            ->select('producto.nombre', DB::raw('sum(pedido_item.cantidad) as unidades'), DB::raw('sum(pedido_item.subtotal) as total'))
            ->groupBy('producto.id', 'producto.nombre')
            ->orderByDesc('unidades')->orderBy('producto.nombre')->limit($limite)->get()
            ->map(fn ($f) => ['nombre' => $f->nombre, 'unidades' => (int) $f->unidades, 'total' => (string) $f->total])->all();
    }

    /**
     * @param  Builder<Pedido>  $consulta
     * @param  array<string, string|null>  $filtros
     * @return Builder<Pedido>
     */
    private function comunes(Builder $consulta, array $filtros, string $columnaFecha): Builder
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $pago = EstadoPago::tryFrom((string) ($filtros['pago'] ?? ''));
        $canal = CanalVenta::tryFrom((string) ($filtros['canal'] ?? ''));

        return $consulta
            ->when($buscar !== '', fn (Builder $q) => $q->where(fn (Builder $qq) => $qq
                ->where('numero', 'like', "%{$buscar}%")
                ->orWhere('nombre_cliente', 'like', "%{$buscar}%")
                ->orWhere('telefono_cliente', 'like', "{$buscar}%")))
            ->when($pago, fn (Builder $q) => $q->where('estado_pago', $pago->value))
            ->when($canal, fn (Builder $q) => $q->where('canal', $canal->value))
            ->when(FiltroDeFechas::inicio($filtros['desde'] ?? null), fn (Builder $q, string $f) => $q->where($columnaFecha, '>=', $f))
            ->when(FiltroDeFechas::fin($filtros['hasta'] ?? null), fn (Builder $q, string $f) => $q->where($columnaFecha, '<=', $f));
    }
}
