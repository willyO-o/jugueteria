<?php

namespace App\Domain\Acceso\Queries;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use Illuminate\Database\Eloquent\Builder;

/** Listado paginado del personal del panel: búsqueda, filtro por estado y por rol, y totales. */
class AdministradorAdminQuery
{
    public const POR_PAGINA = 20;

    /** @return Builder<Administrador> */
    public function builder(): Builder
    {
        return Administrador::query()->with(['roles:id,name']);
    }

    /**
     * @param  array{buscar?: string|null, estado?: string|null, rol?: string|null}  $filtros
     * @return Builder<Administrador>
     */
    public function conFiltros(array $filtros): Builder
    {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $estado = EstadoCuenta::tryFrom((string) ($filtros['estado'] ?? ''));
        $rol = trim((string) ($filtros['rol'] ?? ''));

        return $this->builder()
            ->when($buscar !== '', fn (Builder $q) => $q->where(function (Builder $qq) use ($buscar): void {
                $qq->where('nombre', 'like', "%{$buscar}%")->orWhere('email', 'like', "%{$buscar}%");
            }))
            ->when($estado !== null, fn (Builder $q) => $q->where('estado', $estado->value))
            ->when($rol !== '', fn (Builder $q) => $q->role($rol, Administrador::GUARD))
            ->orderBy('nombre')
            ->orderBy('id');
    }

    /** @return array{total: int, activos: int} */
    public function resumen(): array
    {
        $fila = Administrador::query()
            ->selectRaw('count(*) as total, coalesce(sum(case when estado = ? then 1 else 0 end), 0) as activos', [EstadoCuenta::Activo->value])
            ->toBase()
            ->first();

        return ['total' => (int) $fila->total, 'activos' => (int) $fila->activos];
    }
}
