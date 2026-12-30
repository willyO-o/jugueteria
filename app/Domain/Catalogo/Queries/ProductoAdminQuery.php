<?php

namespace App\Domain\Catalogo\Queries;

use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Producto;
use Illuminate\Database\Eloquent\Builder;

/** Listado del panel (productos y existencias) y buscador de productos de ventas y compras. */
class ProductoAdminQuery
{
    public const POR_PAGINA = 20;

    /**
     * @param  array{buscar?: string|null, estado?: string|null, categoria?: int|null, marca?: int|null, stock?: string|null}  $filtros
     * @return Builder<Producto>
     */
    public function conFiltros(array $filtros): Builder
    {
        $estado = EstadoProducto::tryFrom((string) ($filtros['estado'] ?? ''));

        return Producto::query()
            ->with(['categoria:id,nombre', 'marca:id,nombre', 'portada'])
            ->tap(fn (Builder $q) => $this->buscar($q, (string) ($filtros['buscar'] ?? '')))
            ->when($estado, fn (Builder $q) => $q->where('estado', $estado->value))
            // Toda la rama: elegir «Bebés» incluye sus subcategorías.
            ->when($filtros['categoria'] ?? null, fn (Builder $q, int $id) => $q->whereIn('categoria_id',
                Categoria::query()->select('id')->where('ruta', 'like', (Categoria::query()->whereKey($id)->value('ruta') ?? '-').'%')))
            ->when($filtros['marca'] ?? null, fn (Builder $q, int $id) => $q->where('marca_id', $id))
            ->when(($filtros['stock'] ?? null) === 'agotado', fn (Builder $q) => $q->where('stock', '<=', 0))
            ->when(($filtros['stock'] ?? null) === 'bajo', fn (Builder $q) => $this->stockBajo($q));
    }

    /** @param  Builder<Producto>  $consulta */
    public function buscar(Builder $consulta, string $texto): void
    {
        $texto = trim($texto);

        if ($texto === '') {
            return;
        }

        $consulta->where(fn (Builder $q) => $q
            ->where('nombre', 'like', "%{$texto}%")
            ->orWhere('codigo', 'like', "{$texto}%")
            ->orWhere('codigo_barras', $texto));
    }

    /**
     * Llegó a su mínimo (o se agotó).
     *
     * @param  Builder<Producto>  $consulta
     */
    public function stockBajo(Builder $consulta): void
    {
        $consulta->whereColumn('stock', '<=', 'stock_minimo')->where('estado', '!=', EstadoProducto::Archivado->value);
    }

    /** @return array{total: int, publicados: int, agotados: int, bajos: int, unidades: int, valor: string} */
    public function resumen(): array
    {
        $archivado = EstadoProducto::Archivado->value;
        $fila = Producto::query()->toBase()->selectRaw(
            'count(*) as total,
             coalesce(sum(case when estado = ? then 1 else 0 end), 0) as publicados,
             coalesce(sum(case when estado <> ? and stock <= 0 then 1 else 0 end), 0) as agotados,
             coalesce(sum(case when estado <> ? and stock > 0 and stock <= stock_minimo then 1 else 0 end), 0) as bajos,
             coalesce(sum(stock), 0) as unidades,
             coalesce(sum(stock * costo), 0) as valor',
            [EstadoProducto::Publicado->value, $archivado, $archivado],
        )->first();

        return [
            'total' => (int) $fila->total,
            'publicados' => (int) $fila->publicados,
            'agotados' => (int) $fila->agotados,
            'bajos' => (int) $fila->bajos,
            'unidades' => (int) $fila->unidades,
            'valor' => (string) $fila->valor,
        ];
    }

    /**
     * Resultados del buscador de ventas y compras.
     *
     * @return list<array<string, mixed>>
     */
    public function paraSelector(string $texto, bool $conCosto): array
    {
        return Producto::query()
            ->with('portada')
            ->where('estado', '!=', EstadoProducto::Archivado->value)
            ->tap(fn (Builder $q) => $this->buscar($q, $texto))
            ->orderBy('nombre')
            ->limit(12)
            ->get()
            ->map(fn (Producto $p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'codigo' => $p->codigo,
                'precio' => $p->precio_venta,
                'stock' => $p->stock,
                'imagenUrl' => $p->portada?->url,
                ...($conCosto ? ['costo' => $p->costo] : []),
            ])
            ->all();
    }
}
