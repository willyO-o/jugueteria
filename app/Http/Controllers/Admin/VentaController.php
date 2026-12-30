<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Queries\ProductoAdminQuery;
use App\Domain\Pedido\Actions\GuardarPedidoInterno;
use App\Domain\Pedido\Enums\CanalVenta;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Enums\MetodoPago;
use App\Domain\Pedido\Queries\PedidoQuery;
use App\Domain\Tienda\Enums\Departamento;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PedidoInternoRequest;
use App\Http\Resources\Admin\PedidoResource;
use App\Support\Dinero;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Registro y reporte de ventas (de mostrador, por WhatsApp y de la web ya confirmadas). */
#[Middleware('permiso:ventas')]
class VentaController extends Controller
{
    use PaginaParaInertia;

    public function index(Request $request, PedidoQuery $consulta): Response
    {
        $filtros = [
            'buscar' => $request->string('buscar')->toString() ?: null,
            'pago' => $request->string('pago')->toString() ?: null,
            'canal' => $request->string('canal')->toString() ?: null,
            // Abre en el mes en curso; vacío explícito (`desde=`) = todo el período.
            'desde' => $request->has('desde') ? ($request->input('desde') ?: null) : now()->startOfMonth()->format('Y-m-d'),
            'hasta' => $request->has('hasta') ? ($request->input('hasta') ?: null) : now()->format('Y-m-d'),
        ];
        $ventas = $consulta->ventas($filtros)->withSum('items as unidades', 'cantidad')
            ->orderByDesc('vendido_en')->orderByDesc('id')->paginate(PedidoQuery::POR_PAGINA)->withQueryString();
        $resumen = $consulta->resumenVentas($filtros);

        return Inertia::render('Admin/Ventas/Index', [
            'ventas' => PedidoResource::collection($ventas->items())->resolve(),
            'meta' => $this->meta($ventas),
            'filtros' => $filtros,
            'resumen' => [
                'cantidad' => $resumen['cantidad'],
                'total' => Dinero::bob($resumen['total']),
                'porCobrar' => Dinero::bob($resumen['por_cobrar']),
                'ganancia' => $request->user('admin')->can('productos.costos') ? Dinero::bob($resumen['ganancia']) : null,
            ],
            'cobros' => array_map(fn (array $c) => ['metodo' => $c['metodo'], 'monto' => Dinero::bob($c['monto'])], $consulta->cobrosPorMetodo($filtros['desde'], $filtros['hasta'])),
            'estadosPago' => $this->opciones(EstadoPago::cases()),
            'canales' => $this->opciones(CanalVenta::cases()),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Ventas/Form', [
            'pedido' => null,
            'departamentos' => $this->opciones(Departamento::cases()),
            'metodosPago' => $this->opciones(MetodoPago::cases()),
        ]);
    }

    public function store(PedidoInternoRequest $request, GuardarPedidoInterno $guardar): RedirectResponse
    {
        $datos = $request->datosPedido();

        abort_if((float) ($datos['descuento'] ?? 0) > 0 && ! $request->user('admin')->can('ventas.descuento'), 403, 'No tienes permiso para dar descuentos.');

        $pedido = $guardar->crear($datos, $request->cantidades(), $request->validated('pago'), $request->user('admin'));

        // Un rol propio puede vender sin poder ver pedidos: vuelve a donde sí puede entrar.
        return ($request->user('admin')->can('pedidos.ver') ? redirect()->route('admin.pedidos.show', $pedido) : redirect()->route('admin.ventas.index'))
            ->with('success', "Venta {$pedido->numero} registrada.");
    }

    /** Buscador de productos del formulario. */
    public function productos(Request $request, ProductoAdminQuery $consulta): JsonResponse
    {
        return response()->json($consulta->paraSelector($request->string('buscar')->toString(), conCosto: false));
    }
}
