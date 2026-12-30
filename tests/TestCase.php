<?php

namespace Tests;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    /**
     * Los tests de `Tests\Feature\Admin` entran ya como super administrador (todo el panel exige
     * sesión y permiso). Una clase que pruebe justamente el acceso lo apaga con `false`.
     */
    protected bool $iniciarSesionAdmin = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->iniciarSesionAdmin && str_starts_with(static::class, 'Tests\\Feature\\Admin\\')) {
            $this->actingAsAdmin();
        }
    }

    /**
     * Cada petición de una prueba empieza sin lo que otra dejó en memoria (`ArbolCategorias`, `Carrito`), como en
     * producción, donde cada una es un proceso nuevo.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /** Inicia sesión en el panel (guard `admin`) con el rol indicado. */
    protected function actingAsAdmin(string $rol = CatalogoPermisos::ROL_SUPER): Administrador
    {
        $administrador = Administrador::factory()->conRol($rol)->create();

        $this->actingAs($administrador, Administrador::GUARD);

        return $administrador;
    }

    /**
     * Rol propio (no base) con esos permisos; los permisos ya deben estar sembrados (`RolesYPermisosSeeder`).
     *
     * @param  list<string>  $permisos
     */
    protected function crearRol(string $nombre, array $permisos = []): Role
    {
        return Role::create(['name' => $nombre, 'guard_name' => Administrador::GUARD])->givePermissionTo($permisos);
    }
}
