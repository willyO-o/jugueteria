<?php

namespace App\Http\Resources\Admin;

use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Role;

/**
 * Un rol del panel. `permissions_count`/`usuarios_count` los trae `RolAdminQuery` (subconsultas); `permisos` sólo
 * viaja cuando la relación ya está cargada (el formulario de edición).
 *
 * @mixin Role
 */
class RolResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $esSuper = $this->name === CatalogoPermisos::ROL_SUPER;
        $esBase = CatalogoPermisos::esRolBase($this->name);
        $usuarios = (int) ($this->usuarios_count ?? 0);

        return [
            'id' => $this->id,
            'nombre' => $this->name,
            'descripcion' => $this->descripcion,
            'esBase' => $esBase,
            'esSuper' => $esSuper,
            // El súper administrador pasa todo por `Gate::before`: se muestra con todos sus permisos.
            'cantidadPermisos' => $esSuper ? count(CatalogoPermisos::permisos()) : (int) ($this->permissions_count ?? 0),
            'cantidadUsuarios' => $usuarios,
            'editable' => ! $esSuper,
            'eliminable' => ! $esBase && $usuarios === 0,
            'permisos' => $this->whenLoaded('permissions', fn () => $esSuper
                ? CatalogoPermisos::permisos()
                : $this->permissions->pluck('name')->values()->all()),
        ];
    }
}
