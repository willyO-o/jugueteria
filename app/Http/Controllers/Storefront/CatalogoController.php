<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Queries\ProductoTiendaQuery;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Domain\Tienda\Services\Carrito;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductoTarjetaResource;
use App\Support\Dinero;
use App\Support\MetaPublica;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Catálogo (completo o de una categoría) y ficha del producto. */
class CatalogoController extends Controller
{
    use PaginaParaInertia;

    public function __construct(
        private readonly ProductoTiendaQuery $productos,
        private readonly ArbolCategorias $arbol,
    ) {}

    public function index(Request $request): Response
    {
        return $this->listado($request);
    }

    public function categoria(Request $request, string $categoria): Response
    {
        return $this->listado($request, $this->arbol->visiblePorSlug($categoria) ?? abort(404));
    }

    public function producto(string $producto): Response
    {
        $producto = $this->productos->visibles()->with(['categoria', 'marca:id,nombre,slug', 'imagenes', 'portada'])->where('slug', $producto)->firstOrFail();

        return Inertia::render('Storefront/Producto', [
            'seoMeta' => MetaPublica::para(
                $producto->nombre,
                Dinero::bob($producto->precio_venta).'. '.($producto->descripcion ?: 'Entregas en La Paz y El Alto, y envíos por pagar al resto de Bolivia.'),
                $producto->portada?->url,
                'product',
            ),
            'producto' => [
                ...ProductoTarjetaResource::make($producto)->resolve(),
                'codigo' => $producto->codigo,
                'descripcion' => $producto->descripcion,
                'precioNumero' => $producto->precio_venta,
                'marcaSlug' => $producto->marca_id === null ? null : $producto->marca->slug,
                'imagenes' => $producto->imagenes->pluck('url')->all(),
                'maximo' => max(0, min($producto->stock, Carrito::MAXIMO_POR_LINEA)),
                'quedanPocos' => $producto->stock > 0 && $producto->stock <= 5 ? $producto->stock : null,
            ],
            'camino' => $this->arbol->camino($producto->categoria),
            'relacionados' => ProductoTarjetaResource::collection($this->productos->relacionados($producto, 4))->resolve(),
        ]);
    }

    private function listado(Request $request, ?Categoria $categoria = null): Response
    {
        $precio = fn (string $clave): ?float => is_numeric($request->input($clave)) && $request->input($clave) >= 0 ? (float) $request->input($clave) : null;
        $orden = (string) $request->input('orden', 'recientes');

        $filtros = [
            'buscar' => mb_substr($request->string('buscar')->trim()->toString(), 0, 80) ?: null,
            'marca' => $request->string('marca')->toString() ?: null,
            'edad' => is_numeric($request->input('edad')) ? min(99, max(0, (int) $request->input('edad'))) : null,
            'precio_min' => $precio('precio_min'),
            'precio_max' => $precio('precio_max'),
            'oferta' => $request->boolean('oferta'),
            'orden' => isset(ProductoTiendaQuery::ORDENES[$orden]) ? $orden : 'recientes',
        ];
        $productos = $this->productos->catalogo($filtros, $categoria)->paginate(ProductoTiendaQuery::POR_PAGINA)->withQueryString();

        $titulo = $filtros['buscar'] !== null ? "Resultados de «{$filtros['buscar']}»" : ($categoria->nombre ?? 'Todos los juguetes');
        // Sólo se indexa el listado limpio: cada combinación de filtros sería una página duplicada.
        $conFiltros = array_filter([...$filtros, 'edad' => $filtros['edad'] !== null, 'orden' => $filtros['orden'] !== 'recientes']) !== [];

        return Inertia::render('Storefront/Catalogo', [
            'seoMeta' => MetaPublica::para(
                $titulo,
                $categoria?->descripcion ?: "{$titulo} en venta. Entregas en La Paz y El Alto, y envíos por pagar al resto de Bolivia.",
                $categoria?->imagen_url,
                noindex: $conFiltros,
            ),
            'titulo' => $titulo,
            'productos' => ProductoTarjetaResource::collection($productos->items())->resolve(),
            'meta' => $this->meta($productos),
            'filtros' => $filtros,
            'categoria' => $categoria === null ? null : ['id' => $categoria->id, 'nombre' => $categoria->nombre, 'slug' => $categoria->slug, 'descripcion' => $categoria->descripcion],
            'camino' => $categoria === null ? [] : $this->arbol->camino($categoria),
            'marcas' => $this->productos->marcas($categoria),
            'ordenes' => array_map(fn (string $v, string $l) => ['value' => $v, 'label' => $l], array_keys(ProductoTiendaQuery::ORDENES), ProductoTiendaQuery::ORDENES),
        ]);
    }
}
