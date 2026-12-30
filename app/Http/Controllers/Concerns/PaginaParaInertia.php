<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** La forma de paginación que esperan `AdminPagination` y el catálogo público. */
trait PaginaParaInertia
{
    /**
     * @param  LengthAwarePaginator<int, mixed>  $pagina
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}
     */
    protected function meta(LengthAwarePaginator $pagina): array
    {
        return [
            'current_page' => $pagina->currentPage(),
            'last_page' => $pagina->lastPage(),
            'per_page' => $pagina->perPage(),
            'total' => $pagina->total(),
            'from' => $pagina->firstItem(),
            'to' => $pagina->lastItem(),
        ];
    }

    /**
     * Casos de un enum como opciones de un `<select>`.
     *
     * @param  array<int, \BackedEnum>  $casos
     * @return list<array{value: int|string, label: string}>
     */
    protected function opciones(array $casos): array
    {
        return array_map(fn ($caso) => ['value' => $caso->value, 'label' => $caso->etiqueta()], array_values($casos));
    }
}
