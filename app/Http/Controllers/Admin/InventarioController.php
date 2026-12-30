<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Models\Producto;
use App\Domain\Catalogo\Queries\ProductoAdminQuery;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Domain\Inventario\Actions\AjustarStock;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Models\MovimientoInventario;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ProductoResource;
use App\Support\Dinero;
use App\Support\FiltroDeFechas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Existencias, ajustes por conteo y el libro de movimientos. */
#[Middleware('permiso:inventario')]
class InventarioController extends Controller
{
    use PaginaParaInertia;

    public function index(Request $request, ProductoAdminQuery $consulta, ArbolCategorias $arbol): Response
    {
        $filtros = [
            'buscar' => $request->string('buscar')->toString() ?: null,
            'categoria' => $request->integer('categoria') ?: null,
            'stock' => in_array($request->input('stock'), ['bajo', 'agotado'], true) ? $request->input('stock') : null,
        ];
        $productos = $consulta->conFiltros($filtros)->orderBy('nombre')->orderBy('id')->paginate(ProductoAdminQuery::POR_PAGINA)->withQueryString();
        $resumen = $consulta->resumen();

        return Inertia::render('Admin/Inventario/Index', [
            'productos' => ProductoResource::collection($productos->items())->resolve(),
            'meta' => $this->meta($productos),
            'filtros' => $filtros,
            'resumen' => [
                'unidades' => $resumen['unidades'],
                'bajos' => $resumen['bajos'],
                'agotados' => $resumen['agotados'],
                'valor' => $request->user('admin')->can('productos.costos') ? Dinero::bob($resumen['valor']) : null,
            ],
            'categorias' => $arbol->opciones(),
        ]);
    }

    public function ajustar(Request $request, Producto $producto, AjustarStock $ajustar): RedirectResponse
    {
        $datos = $request->validate([
            'contado' => ['required', 'integer', 'min:0', 'max:1000000'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $movimiento = $ajustar->ejecutar($producto, (int) $datos['contado'], $datos['motivo'], $request->user('admin'));

        return back()->with('success', $movimiento === null
            ? "«{$producto->nombre}» ya tenía ese stock: no hubo cambios."
            : "Stock de «{$producto->nombre}»: {$movimiento->stock_anterior} → {$movimiento->stock_nuevo}.");
    }

    public function movimientos(Request $request): Response
    {
        $filtros = [
            'buscar' => $request->string('buscar')->trim()->toString() ?: null,
            'tipo' => $request->string('tipo')->toString() ?: null,
            'desde' => $request->string('desde')->toString() ?: null,
            'hasta' => $request->string('hasta')->toString() ?: null,
        ];
        $tipo = TipoMovimiento::tryFrom((string) $filtros['tipo']);

        $movimientos = MovimientoInventario::query()
            ->with(['producto:id,nombre,codigo', 'administrador:id,nombre'])
            ->when($filtros['buscar'], fn ($q, $b) => $q->where(fn ($qq) => $qq
                ->where('documento', $b)
                ->orWhereIn('producto_id', Producto::query()->select('id')->where('nombre', 'like', "%{$b}%")->orWhere('codigo', 'like', "{$b}%"))))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo->value))
            ->when(FiltroDeFechas::inicio($filtros['desde']), fn ($q, $f) => $q->where('created_at', '>=', $f))
            ->when(FiltroDeFechas::fin($filtros['hasta']), fn ($q, $f) => $q->where('created_at', '<=', $f))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return Inertia::render('Admin/Inventario/Movimientos', [
            'movimientos' => collect($movimientos->items())->map(fn (MovimientoInventario $m) => [
                'id' => $m->id,
                'fecha' => $m->created_at->format('d/m/Y H:i'),
                'producto' => $m->producto->nombre,
                'codigo' => $m->producto->codigo,
                'tipo' => $m->tipo->etiqueta(),
                'cantidad' => $m->cantidad,
                'anterior' => $m->stock_anterior,
                'nuevo' => $m->stock_nuevo,
                'documento' => $m->documento,
                'nota' => $m->nota,
                'autor' => $m->administrador_id === null ? null : $m->administrador?->nombre,
            ])->all(),
            'meta' => $this->meta($movimientos),
            'filtros' => $filtros,
            'tipos' => $this->opciones(TipoMovimiento::cases()),
        ]);
    }
}
