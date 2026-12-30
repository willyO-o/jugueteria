<?php

namespace App\Domain\Catalogo\Services;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Categoria;
use Illuminate\Support\Collection;

/**
 * El árbol de categorías en memoria: UNA consulta por petición sobre una tabla pequeña (se registra como `scoped`).
 * Una categoría es visible en la tienda sólo si ella y todas sus ancestras están activas.
 */
class ArbolCategorias
{
    /** @var Collection<int|string, Collection<int, Categoria>>|null hijas por id del padre ('' = raíces) */
    private ?Collection $porPadre = null;

    /** @return Collection<int|string, Collection<int, Categoria>> */
    private function porPadre(): Collection
    {
        return $this->porPadre ??= Categoria::query()
            ->orderBy('orden')->orderBy('nombre')
            ->get(['id', 'categoria_padre_id', 'nombre', 'slug', 'descripcion', 'imagen', 'nivel', 'ruta', 'orden', 'estado'])
            ->groupBy(fn (Categoria $c) => $c->categoria_padre_id ?? '');
    }

    /**
     * Todas en orden de árbol, para el selector del panel.
     *
     * @return list<array{value: int, label: string, nivel: int, ruta: string}>
     */
    public function opciones(): array
    {
        return $this->enOrden()->map(fn (Categoria $c) => [
            'value' => $c->id, 'label' => $c->nombre, 'nivel' => $c->nivel, 'ruta' => $c->ruta,
        ])->all();
    }

    /** @return Collection<int, Categoria> todas las categorías, cada una seguida de sus descendientes */
    public function enOrden(int|string $padre = ''): Collection
    {
        return $this->porPadre()->get($padre, collect())
            ->flatMap(fn (Categoria $c) => [$c, ...$this->enOrden($c->id)])
            ->values();
    }

    /**
     * El árbol que ve el público.
     *
     * @return list<array<string, mixed>>
     */
    public function publico(int|string $padre = ''): array
    {
        return $this->activas($padre)->map(fn (Categoria $c) => [
            'id' => $c->id,
            'nombre' => $c->nombre,
            'slug' => $c->slug,
            'imagenUrl' => $c->imagen_url,
            'hijas' => $this->publico($c->id),
        ])->values()->all();
    }

    /** @return list<int> ids visibles, de todo el árbol o de una rama (con ella incluida) */
    public function idsVisibles(int|string $padre = ''): array
    {
        return $this->activas($padre)->flatMap(fn (Categoria $c) => [$c->id, ...$this->idsVisibles($c->id)])->values()->all();
    }

    /** La categoría visible con ese slug, o `null`. */
    public function visiblePorSlug(string $slug): ?Categoria
    {
        $categoria = $this->porPadre()->flatten(1)->firstWhere('slug', $slug);

        return $categoria !== null && in_array($categoria->id, $this->idsVisibles(), true) ? $categoria : null;
    }

    /** @return list<array{nombre: string, slug: string}> desde la raíz hasta la categoría */
    public function camino(Categoria $categoria): array
    {
        $porId = $this->porPadre()->flatten(1)->keyBy('id');

        return collect(explode('/', trim($categoria->ruta, '/')))
            ->map(fn (string $id) => $porId->get((int) $id))
            ->filter()
            ->map(fn (Categoria $c) => ['nombre' => $c->nombre, 'slug' => $c->slug])
            ->values()->all();
    }

    /** @return Collection<int, Categoria> */
    private function activas(int|string $padre): Collection
    {
        return $this->porPadre()->get($padre, collect())->filter(fn (Categoria $c) => $c->estado === EstadoRegistro::Activo);
    }
}
