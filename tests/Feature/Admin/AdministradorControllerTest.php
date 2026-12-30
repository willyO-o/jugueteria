<?php

namespace Tests\Feature\Admin;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdministradorControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesYPermisosSeeder::class);
        $this->crearRol('Consulta', ['dashboard.ver', 'usuarios.ver']);
        $this->crearRol('Accesos', ['roles.gestionar']);
    }

    public function test_lista_al_personal_con_su_rol(): void
    {
        Administrador::factory()->conRol('Consulta')->create(['nombre' => 'Luis Vendedor']);

        $this->get(route('admin.administradores.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Administradores/Index')
                ->where('resumen.total', 2)
                ->has('administradores', 2));
    }

    public function test_filtra_por_rol_y_busca_por_nombre(): void
    {
        Administrador::factory()->conRol('Consulta')->create(['nombre' => 'Luis Vendedor']);

        $this->get(route('admin.administradores.index', ['rol' => 'Consulta']))
            ->assertInertia(fn (Assert $page) => $page->has('administradores', 1)->where('administradores.0.nombre', 'Luis Vendedor'));

        $this->get(route('admin.administradores.index', ['buscar' => 'Luis']))
            ->assertInertia(fn (Assert $page) => $page->has('administradores', 1));
    }

    public function test_crea_un_administrador_con_rol_y_contrasena_hasheada(): void
    {
        $this->post(route('admin.administradores.store'), $this->datos(['email' => 'nuevo@mariplace.test']))
            ->assertSessionHasNoErrors();

        $nuevo = Administrador::query()->where('email', 'nuevo@mariplace.test')->sole();
        $this->assertTrue($nuevo->hasRole('Consulta'));
        $this->assertTrue(Hash::check('una-clave-larga-123', $nuevo->password));
    }

    public function test_valida_correo_unico_rol_valido_y_contrasena(): void
    {
        Administrador::factory()->create(['email' => 'repetido@mariplace.test']);

        $this->post(route('admin.administradores.store'), $this->datos(['email' => 'repetido@mariplace.test', 'roles' => ['Inventado'], 'password' => 'corta', 'password_confirmation' => 'corta']))
            ->assertSessionHasErrors(['email', 'roles.0', 'password']);

        $this->post(route('admin.administradores.store'), $this->datos(['email' => 'otra@mariplace.test', 'roles' => []]))
            ->assertSessionHasErrors('roles');
    }

    public function test_un_usuario_puede_tener_varios_roles_y_suma_sus_permisos(): void
    {
        $this->post(route('admin.administradores.store'), $this->datos([
            'email' => 'multirol@mariplace.test',
            'roles' => ['Consulta', 'Accesos'],
        ]))->assertSessionHasNoErrors();

        $nuevo = Administrador::query()->where('email', 'multirol@mariplace.test')->sole();
        $this->assertEqualsCanonicalizing(['Consulta', 'Accesos'], $nuevo->getRoleNames()->all());
        // Los permisos de ambos roles se suman; lo que ninguno da sigue negado.
        $this->assertTrue($nuevo->can('usuarios.ver'));
        $this->assertTrue($nuevo->can('roles.gestionar'));
        $this->assertFalse($nuevo->can('usuarios.gestionar'));

        $this->get(route('admin.administradores.index'))->assertInertia(fn (Assert $page) => $page
            ->where('administradores', fn ($filas) => collect($filas)->firstWhere('email', 'multirol@mariplace.test')['roles'] === ['Consulta', 'Accesos']
                || collect($filas)->firstWhere('email', 'multirol@mariplace.test')['roles'] === ['Accesos', 'Consulta'])
            ->where('filterOptions.roles.0.value', CatalogoPermisos::ROL_SUPER)
            ->where('filterOptions.roles.0.descripcion', CatalogoPermisos::descripcionesDeRoles()[CatalogoPermisos::ROL_SUPER]));
    }

    public function test_un_rol_creado_a_mano_se_puede_asignar(): void
    {
        $this->post(route('admin.roles.store'), ['nombre' => 'Supervisor', 'permisos' => ['usuarios.ver']])->assertRedirect();

        $this->post(route('admin.administradores.store'), $this->datos(['email' => 'super-visor@mariplace.test', 'roles' => ['Supervisor']]))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Administrador::query()->where('email', 'super-visor@mariplace.test')->sole()->can('usuarios.ver'));
    }

    /** El formato anterior (un solo `rol`) se sigue aceptando. */
    public function test_acepta_todavia_un_solo_rol_con_el_formato_anterior(): void
    {
        $datos = $this->datos(['email' => 'formato-viejo@mariplace.test', 'rol' => 'Accesos']);
        unset($datos['roles']);

        $this->post(route('admin.administradores.store'), $datos)->assertSessionHasNoErrors();

        $this->assertSame(['Accesos'], Administrador::query()->where('email', 'formato-viejo@mariplace.test')->sole()->getRoleNames()->all());
    }

    /** Un rol dinámico con `usuarios.gestionar` no basta para fabricar super administradores (ni para dejar de serlo). */
    public function test_solo_un_super_administrador_da_o_quita_el_rol_super(): void
    {
        $this->post(route('admin.roles.store'), ['nombre' => 'Jefe de personal', 'permisos' => ['usuarios.gestionar']]);
        $jefe = Administrador::factory()->conRol('Jefe de personal')->create();
        $this->actingAs($jefe, Administrador::GUARD);

        $this->post(route('admin.administradores.store'), $this->datos(['email' => 'nuevo-super@mariplace.test', 'roles' => [CatalogoPermisos::ROL_SUPER]]))
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('administrador', ['email' => 'nuevo-super@mariplace.test']);

        $this->put(route('admin.administradores.update', $jefe), $this->datos(['email' => $jefe->email, 'roles' => ['Jefe de personal', CatalogoPermisos::ROL_SUPER], 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHas('error');
        $this->assertFalse($jefe->refresh()->hasRole(CatalogoPermisos::ROL_SUPER));

        // Sí puede dar y cambiar los demás roles.
        $this->post(route('admin.administradores.store'), $this->datos(['email' => 'cajero@mariplace.test', 'roles' => ['Consulta']]))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Administrador::query()->where('email', 'cajero@mariplace.test')->sole()->hasRole('Consulta'));
    }

    public function test_al_editar_una_contrasena_vacia_conserva_la_actual_y_cambia_el_rol(): void
    {
        $vendedor = Administrador::factory()->conRol('Consulta')->create();
        $hash = $vendedor->password;

        $this->put(route('admin.administradores.update', $vendedor), $this->datos([
            'email' => $vendedor->email,
            'roles' => ['Accesos'],
            'password' => '',
            'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $vendedor->refresh();
        $this->assertSame($hash, $vendedor->password);
        $this->assertTrue($vendedor->hasRole('Accesos'));
        $this->assertFalse($vendedor->hasRole('Consulta'));
    }

    public function test_inactivar_y_reactivar(): void
    {
        $vendedor = Administrador::factory()->conRol('Consulta')->create();

        $this->put(route('admin.administradores.toggle', $vendedor))->assertSessionHas('success');
        $this->assertSame(EstadoCuenta::Inactivo, $vendedor->refresh()->estado);

        $this->put(route('admin.administradores.toggle', $vendedor));
        $this->assertSame(EstadoCuenta::Activo, $vendedor->refresh()->estado);
    }

    public function test_nadie_puede_inactivar_su_propia_cuenta(): void
    {
        $yo = Administrador::query()->sole();

        $this->put(route('admin.administradores.toggle', $yo))->assertSessionHas('error');

        $this->assertSame(EstadoCuenta::Activo, $yo->refresh()->estado);
    }

    public function test_siempre_queda_un_super_administrador_activo(): void
    {
        $yo = Administrador::query()->sole();

        $this->put(route('admin.administradores.update', $yo), $this->datos([
            'email' => $yo->email,
            'roles' => ['Consulta'],
            'password' => '',
            'password_confirmation' => '',
        ]))->assertSessionHas('error');

        $this->assertTrue($yo->refresh()->hasRole(CatalogoPermisos::ROL_SUPER));
    }

    public function test_se_puede_inactivar_a_otro_super_si_queda_uno_activo(): void
    {
        $otro = Administrador::factory()->conRol(CatalogoPermisos::ROL_SUPER)->create();

        $this->put(route('admin.administradores.toggle', $otro))->assertSessionHas('success');

        $this->assertSame(EstadoCuenta::Inactivo, $otro->refresh()->estado);
    }

    /** @return array<string, mixed> */
    private function datos(array $extra = []): array
    {
        return $extra + [
            'nombre' => 'Persona Nueva',
            'email' => 'persona@mariplace.test',
            'telefono' => null,
            'estado' => 'ACTIVO',
            'roles' => ['Consulta'],
            'password' => 'una-clave-larga-123',
            'password_confirmation' => 'una-clave-larga-123',
        ];
    }
}
