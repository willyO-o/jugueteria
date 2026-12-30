<?php

namespace App\Domain\Catalogo\Queries;

use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Marca;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Catalogo\Services\ArbolCategorias;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Lo que ve el público: productos publicados cuya categoría está activa. */
class ProductoTiendaQuery
{
    public const POR_PAGINA = 24;

    /** @var array<string, string> */
    public const ORDENES = [
        'recientes' => 'Más recientes',
        'precio_asc' => 'Precio: menor a mayor',
        'precio_desc' => 'Precio: mayor a menor',
        'nombre' => 'Nombre: A a Z',
    ];

    public function __construct(private readonly ArbolCategorias $arbol) {}

    /** @return Builder<Producto> */
    public function visibles(): Builder
    {
        return Producto::query()
            ->where('estado', EstadoProducto::Publicado->value)
            ->whereIn('categoria_id', $this->arbol->idsVisibles());
    }

    /**
     * @param  array{buscar?: string|null, marca?: string|null, edad?: int|null, precio_min?: float|null, precio_max?: float|null, oferta?: bool, orden?: string|null}  $filtros
     * @return Builder<Producto>
     */
    public function catalogo(array $filtros, ?Categoria $categoria = null): Builder
    {
        $texto = trim((string) ($filtros['buscar'] ?? ''));

        $consulta = $this->visibles()
            ->with(['marca:id,nombre', 'portada'])
            ->when($categoria, fn (Builder $q) => $q->whereIn('categoria_id', [$categoria->id, ...$this->arbol->idsVisibles($categoria->id)]))
            // Cada palabra debe aparecer: «pista autos» encuentra «Pista de autos».
            ->when($texto !== '', function (Builder $q) use ($texto): void {
                foreach (array_slice(preg_split('/\s+/', $texto) ?: [], 0, 6) as $palabra) {
                    $q->where(fn (Builder $qq) => $qq->where('nombre', 'like', "%{$palabra}%")
                        ->orWhere('codigo', $palabra)
                        ->orWhereHas('marca', fn (Builder $m) => $m->where('nombre', 'like', "%{$palabra}%")));
                }
            })
            ->when($filtros['marca'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('marca', fn (Builder $m) => $m->where('slug', $slug)))
            ->when(($filtros['edad'] ?? null) !== null, fn (Builder $q) => $q
                ->where(fn (Builder $qq) => $qq->whereNull('edad_desde')->orWhere('edad_desde', '<=', $filtros['edad']))
                ->where(fn (Builder $qq) => $qq->whereNull('edad_hasta')->orWhere('edad_hasta', '>=', $filtros['edad']))
                // Sin ninguna edad cargada no se puede afirmar que sirva.
                ->where(fn (Builder $qq) => $qq->whereNotNull('edad_desde')->orWhereNotNull('edad_hasta')))
            ->when(($filtros['precio_min'] ?? null) !== null, fn (Builder $q) => $q->where('precio_venta', '>=', $filtros['precio_min']))
            ->when(($filtros['precio_max'] ?? null) !== null, fn (Builder $q) => $q->where('precio_venta', '<=', $filtros['precio_max']))
            ->when($filtros['oferta'] ?? false, fn (Builder $q) => $q->whereNotNull('precio_oferta'))
            // Lo agotado se sigue viendo, pero al final.
            ->orderByRaw('case when stock > 0 then 0 else 1 end');

        return match ($filtros['orden'] ?? 'recientes') {
            'precio_asc' => $consulta->orderBy('precio_venta')->orderByDesc('id'),
            'precio_desc' => $consulta->orderByDesc('precio_venta')->orderByDesc('id'),
            'nombre' => $consulta->orderBy('nombre')->orderByDesc('id'),
            default => $consulta->orderByDesc('publicado_en')->orderByDesc('id'),
        };
    }

    /** @return Collection<int, Producto> */
    public function destacados(int $limite): Collection
    {
        return $this->visibles()->with(['marca:id,nombre', 'portada'])->where('destacado', true)->where('stock', '>', 0)
            ->orderByDesc('publicado_en')->orderByDesc('id')->limit($limite)->get();
    }

    /** @return Collection<int, Producto> */
    public function relacionados(Producto $producto, int $limite): Collection
    {
        return $this->visibles()->with(['marca:id,nombre', 'portada'])->where('categoria_id', $producto->categoria_id)
            ->whereKeyNot($producto->id)->where('stock', '>', 0)->orderByDesc('publicado_en')->orderByDesc('id')->limit($limite)->get();
    }

    /** @return list<array{nombre: string, slug: string}> marcas con algo a la venta */
    public function marcas(?Categoria $categoria = null): array
    {
        $productos = $this->visibles()->select('marca_id')->whereNotNull('marca_id')
            ->when($categoria, fn (Builder $q) => $q->whereIn('categoria_id', [$categoria->id, ...$this->arbol->idsVisibles($categoria->id)]));

        return Marca::query()->where('estado', EstadoRegistro::Activo->value)->whereIn('id', $productos)->orderBy('nombre')
            ->get(['nombre', 'slug'])->map(fn (Marca $m) => ['nombre' => $m->nombre, 'slug' => $m->slug])->all();
    }
}
