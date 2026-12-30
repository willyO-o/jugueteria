<?php

namespace App\Domain\Acceso\Actions;

use App\Domain\Acceso\Exceptions\RolProtegidoException;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Alta, edición, eliminación y restablecimiento de los roles del panel (guard `admin`). Las reglas que protegen
 * el acceso viven aquí, no sólo en el FormRequest, para que valgan por cualquier vía:
 * - El «Super administrador» no se edita ni se elimina (tiene acceso total por `Gate::before`).
 * - Un rol base ({@see CatalogoPermisos::roles()}) no se renombra ni se elimina: el código lo reconoce por su
 *   nombre. Sus permisos sí se ajustan, y «restablecer» le devuelve los sugeridos.
 * - Un rol asignado a alguien no se elimina.
 * - Sólo se guardan permisos que existen en el catálogo, y quien gestiona un módulo también lo ve.
 */
class GuardarRol
{
    /**
     * @param  array{nombre: string, descripcion?: ?string, permisos?: list<string>}  $datos
     *
     * @throws RolProtegidoException
     */
    public function ejecutar(array $datos, ?Role $rol = null): Role
    {
        return DB::transaction(function () use ($datos, $rol): Role {
            if ($rol !== null) {
                $this->exigirEditable($rol);

                if (CatalogoPermisos::esRolBase($rol->name) && $datos['nombre'] !== $rol->name) {
                    throw RolProtegidoException::baseNoSeRenombra();
                }
            }

            $rol ??= new Role(['guard_name' => Administrador::GUARD]);
            $rol->forceFill([
                'name' => $datos['nombre'],
                'guard_name' => Administrador::GUARD,
                'descripcion' => filled($datos['descripcion'] ?? null) ? trim((string) $datos['descripcion']) : null,
            ])->save();

            $rol->syncPermissions(self::normalizar($datos['permisos'] ?? []));
            $this->olvidarCache();

            return $rol;
        });
    }

    /** @throws RolProtegidoException */
    public function eliminar(Role $rol): void
    {
        DB::transaction(function () use ($rol): void {
            $this->exigirEditable($rol);

            if (CatalogoPermisos::esRolBase($rol->name)) {
                throw RolProtegidoException::baseNoSeElimina();
            }

            $usuarios = self::usuariosCon($rol);

            if ($usuarios > 0) {
                throw RolProtegidoException::enUso($usuarios);
            }

            $rol->delete();
            $this->olvidarCache();
        });
    }

    /**
     * Devuelve a un rol base sus permisos sugeridos (los del catálogo), descartando lo que se le haya cambiado.
     *
     * @throws RolProtegidoException
     */
    public function restablecer(Role $rol): Role
    {
        $this->exigirEditable($rol);

        if (! CatalogoPermisos::esRolBase($rol->name)) {
            throw RolProtegidoException::noEsBase();
        }

        $rol->syncPermissions(CatalogoPermisos::roles()[$rol->name]);
        $this->olvidarCache();

        return $rol;
    }

    /**
     * Sólo permisos del catálogo, sin repetir y en su orden; quien gestiona un módulo (o tiene uno de sus permisos
     * especiales) también lo ve — si no, tendría un botón en una pantalla a la que no puede entrar.
     *
     * @param  array<int, mixed>  $permisos
     * @return list<string>
     */
    public static function normalizar(array $permisos): array
    {
        $catalogo = CatalogoPermisos::permisos();
        $elegidos = array_flip(array_filter($permisos, 'is_string'));

        foreach (array_keys($elegidos) as $permiso) {
            $modulo = strstr($permiso, '.', true);

            if ($modulo !== false && in_array("{$modulo}.ver", $catalogo, true)) {
                $elegidos["{$modulo}.ver"] = true;
            }
        }

        return array_values(array_filter($catalogo, fn (string $permiso) => isset($elegidos[$permiso])));
    }

    /** Cuántos usuarios del panel tienen el rol (una consulta). */
    public static function usuariosCon(Role $rol): int
    {
        return DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where(config('permission.column_names.role_pivot_key') ?? 'role_id', $rol->getKey())
            ->where('model_type', (new Administrador)->getMorphClass())
            ->count();
    }

    /** @throws RolProtegidoException */
    private function exigirEditable(Role $rol): void
    {
        if ($rol->name === CatalogoPermisos::ROL_SUPER) {
            throw RolProtegidoException::superNoEditable();
        }
    }

    private function olvidarCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
