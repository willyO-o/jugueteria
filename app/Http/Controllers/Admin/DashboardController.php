<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Models\Producto;
use App\Domain\Catalogo\Queries\ProductoAdminQuery;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Queries\PedidoQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\PedidoResource;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Inicio del panel. Cada bloque llega sólo a quien puede ver su módulo; los demás van en `null`. */
#[Middleware('permiso:dashboard')]
class DashboardController extends Controller
{
    private const DIAS = 14;

    public function __invoke(Request $request, PedidoQuery $pedidos, ProductoAdminQuery $productos): Response
    {
        $usuario = $request->user('admin');

        return Inertia::render('Admin/Dashboard', [
            'ventas' => $usuario->can('ventas.ver') ? $this->ventas($pedidos) : null,
            'pedidos' => $usuario->can('pedidos.ver') ? [
                'pendientes' => $pedidos->porEstado()[EstadoPedido::Pendiente->value] ?? 0,
                'recientes' => PedidoResource::collection($pedidos->pedidos([])->limit(6)->get())->resolve(),
            ] : null,
            'inventario' => $usuario->can('inventario.ver') ? [
                ...array_intersect_key($productos->resumen(), array_flip(['bajos', 'agotados'])),
                'porReponer' => Producto::query()->tap($productos->stockBajo(...))->orderBy('stock')->orderBy('nombre')->limit(6)
                    ->get(['id', 'nombre', 'codigo', 'stock', 'stock_minimo'])->toArray(),
            ] : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function ventas(PedidoQuery $pedidos): array
    {
        $hoy = now()->format('Y-m-d');
        $delDia = $pedidos->resumenVentas(['desde' => $hoy, 'hasta' => $hoy]);
        $delMes = $pedidos->resumenVentas(['desde' => now()->startOfMonth()->format('Y-m-d'), 'hasta' => $hoy]);

        return [
            'hoy' => Dinero::bob($delDia['total']),
            'cantidadHoy' => $delDia['cantidad'],
            'mes' => Dinero::bob($delMes['total']),
            'cantidadMes' => $delMes['cantidad'],
            'porDia' => $pedidos->ventasPorDia(self::DIAS),
            'masVendidos' => array_map(fn (array $p) => [...$p, 'total' => Dinero::bob($p['total'])], $pedidos->masVendidos(30, 5)),
        ];
    }
}
