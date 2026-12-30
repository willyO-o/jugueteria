<?php

namespace Database\Seeders;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder de ROLES Y PERMISOS del panel, según {@see CatalogoPermisos}. Idempotente y NO destructivo: se puede
 * correr cuantas veces haga falta, también en producción, cada vez que se agregue un módulo.
 *
 * 1. Crea los permisos del catálogo que falten.
 * 2. Crea los roles base que falten (Super administrador y Administrador) con su descripción y sus permisos sugeridos.
 * 3. A los roles base que YA existían sólo les SUMA los permisos que acaban de nacer en esta corrida (un módulo
 *    nuevo llega a quien le corresponde) — nunca vuelve a poner un permiso que alguien quitó a propósito en
 *    Roles y permisos, ni toca los roles creados a mano. Para volver a los sugeridos está «Restablecer
 *    sugeridos» en la pantalla de cada rol base.
 * 4. El súper administrador queda siempre con todo (además pasa cualquier chequeo por `Gate::before`).
 */
class RolesYPermisosSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            $nuevos = $this->crearPermisosFaltantes();
            $descripciones = CatalogoPermisos::descripcionesDeRoles();

            foreach (CatalogoPermisos::roles() as $nombre => $sugeridos) {
                $rol = Role::query()->where('name', $nombre)->where('guard_name', Administrador::GUARD)->first();

                if ($rol === null) {
                    $rol = Role::create(['name' => $nombre, 'guard_name' => Administrador::GUARD, 'descripcion' => $descripciones[$nombre] ?? null]);
                    $rol->syncPermissions($sugeridos);

                    continue;
                }

                if ($rol->descripcion === null && isset($descripciones[$nombre])) {
                    $rol->forceFill(['descripcion' => $descripciones[$nombre]])->save();
                }

                if ($nombre === CatalogoPermisos::ROL_SUPER) {
                    $rol->syncPermissions(CatalogoPermisos::permisos());

                    continue;
                }

                $porSumar = array_values(array_intersect($sugeridos, $nuevos));

                if ($porSumar !== []) {
                    $rol->givePermissionTo($porSumar);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Crea los permisos del catálogo que todavía no existen.
     *
     * @return list<string> los que se crearon en esta corrida
     */
    private function crearPermisosFaltantes(): array
    {
        $existentes = Permission::query()->where('guard_name', Administrador::GUARD)->pluck('name')->all();
        $faltantes = array_values(array_diff(CatalogoPermisos::permisos(), $existentes));

        foreach ($faltantes as $permiso) {
            Permission::create(['name' => $permiso, 'guard_name' => Administrador::GUARD]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $faltantes;
    }
}
