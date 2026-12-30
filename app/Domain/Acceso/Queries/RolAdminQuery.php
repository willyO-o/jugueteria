<?php

namespace App\Domain\Acceso\Queries;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Roles del panel (guard `admin`) con cuántos permisos y cuántos usuarios tiene cada uno, resueltos en la misma
 * consulta (subconsultas, sin N+1). Primero los roles base en el orden del catálogo, luego los creados a mano por
 * nombre. Sin paginar: los roles de una tienda son pocos.
 */
class RolAdminQuery
{
    /** @return Builder<Role> */
    public function builder(): Builder
    {
        $tablaRolUsuario = config('permission.table_names.model_has_roles', 'model_has_roles');
        $clave = config('permission.column_names.role_pivot_key') ?? 'role_id';

        return $this->ordenados()
            ->withCount('permissions')
            ->addSelect(['usuarios_count' => DB::table($tablaRolUsuario)
                ->selectRaw('count(*)')
                ->whereColumn("{$tablaRolUsuario}.{$clave}", 'roles.id')
                ->where("{$tablaRolUsuario}.model_type", (new Administrador)->getMorphClass()),
            ]);
    }

    /**
     * Opciones para asignar roles a un usuario: nombre y descripción, en el mismo orden.
     *
     * @return list<array{value: string, label: string, descripcion: ?string}>
     */
    public function opciones(): array
    {
        return $this->ordenados()
            ->get(['name', 'descripcion'])
            ->map(fn (Role $rol) => ['value' => $rol->name, 'label' => $rol->name, 'descripcion' => $rol->descripcion])
            ->values()
            ->all();
    }

    /**
     * Roles del guard `admin`: los base en el orden del catálogo, después el resto por nombre.
     *
     * @return Builder<Role>
     */
    private function ordenados(): Builder
    {
        $base = CatalogoPermisos::nombresDeRoles();

        return Role::query()
            ->where('guard_name', Administrador::GUARD)
            ->orderByRaw(
                'case '.implode(' ', array_map(fn (int $i) => "when name = ? then {$i}", array_keys($base))).' else '.count($base).' end',
                $base,
            )
            ->orderBy('name');
    }
}
