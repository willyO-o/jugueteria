<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Actions\GuardarProducto;
use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Marca;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Catalogo\Queries\ProductoAdminQuery;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductoRequest;
use App\Http\Resources\Admin\ProductoResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

#[Middleware('permiso:productos')]
class ProductoController extends Controller
{
    use PaginaParaInertia;

    public function __construct(
        private readonly GuardarProducto $guardar,
        private readonly ArbolCategorias $arbol,
    ) {}

    public function index(Request $request, ProductoAdminQuery $consulta): Response
    {
        $filtros = [
            'buscar' => $request->string('buscar')->toString() ?: null,
            'estado' => $request->string('estado')->toString() ?: null,
            'categoria' => $request->integer('categoria') ?: null,
            'marca' => $request->integer('marca') ?: null,
        ];
        $productos = $consulta->conFiltros($filtros)->orderByDesc('id')->paginate(ProductoAdminQuery::POR_PAGINA)->withQueryString();
        $resumen = $consulta->resumen();

        return Inertia::render('Admin/Productos/Index', [
            'productos' => ProductoResource::collection($productos->items())->resolve(),
            'meta' => $this->meta($productos),
            'filtros' => $filtros,
            'resumen' => ['total' => $resumen['total'], 'publicados' => $resumen['publicados']],
            'opciones' => $this->listas(),
        ]);
    }

    public function create(): Response
    {
        return $this->formulario();
    }

    public function store(ProductoRequest $request): RedirectResponse
    {
        $producto = $this->guardar->ejecutar(
            $request->datosProducto(),
            $request->validated('galeria') ?? [],
            $request->file('nuevas') ?? [],
            $request->user('admin'),
            costo: $this->costo($request),
            stockInicial: $request->integer('stock_inicial'),
        );

        return redirect()->route('admin.productos.edit', $producto)->with('success', "Producto «{$producto->nombre}» creado.");
    }

    public function edit(Producto $producto): Response
    {
        return $this->formulario($producto->load('imagenes'));
    }

    public function update(ProductoRequest $request, Producto $producto): RedirectResponse
    {
        $this->guardar->ejecutar(
            $request->datosProducto(),
            $request->validated('galeria') ?? [],
            $request->file('nuevas') ?? [],
            $request->user('admin'),
            $producto,
            $this->costo($request),
        );

        return back()->with('success', 'Cambios guardados.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $this->guardar->eliminar($producto);

        return redirect()->route('admin.productos.index')->with('success', "Producto «{$producto->nombre}» eliminado.");
    }

    /** Quien no puede ver el costo tampoco lo puede cambiar. */
    private function costo(ProductoRequest $request): ?string
    {
        return $request->filled('costo') && $request->user('admin')->can('productos.costos') ? (string) $request->validated('costo') : null;
    }

    private function formulario(?Producto $producto = null): Response
    {
        return Inertia::render('Admin/Productos/Form', [
            'producto' => $producto === null ? null : ProductoResource::make($producto)->resolve(),
            'opciones' => $this->listas(),
            'estadosRegistro' => $this->opciones(EstadoRegistro::cases()),
        ]);
    }

    /** @return array<string, mixed> */
    private function listas(): array
    {
        return [
            'categorias' => $this->arbol->opciones(),
            'marcas' => Marca::query()->orderBy('nombre')->get(['id', 'nombre'])->map(fn (Marca $m) => ['value' => $m->id, 'label' => $m->nombre])->all(),
            'estados' => $this->opciones(EstadoProducto::cases()),
        ];
    }
}
