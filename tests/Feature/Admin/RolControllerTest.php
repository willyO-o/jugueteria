<?php

namespace Tests\Feature\Admin;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesYPermisosSeeder::class);
    }

    private function rol(string $nombre): Role
    {
        return Role::findByName($nombre, Administrador::GUARD);
    }

    public function test_lista_los_roles_base_primero_con_sus_conteos(): void
    {
        Administrador::factory()->conRol(CatalogoPermisos::ROL_ADMINISTRADOR)->count(2)->create();
        Role::create(['name' => 'Auditor', 'guard_name' => Administrador::GUARD]);
        // El primer rol creado a mano va después de todos los roles base.
        $primeroPropio = count(CatalogoPermisos::roles());

        $this->get(route('admin.roles.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Roles/Index')
            ->has('roles', count(CatalogoPermisos::roles()) + 1)
            ->where('roles.0.nombre', CatalogoPermisos::ROL_SUPER)
            ->where('roles.0.editable', false)
            ->where('roles.0.cantidadPermisos', count(CatalogoPermisos::permisos()))
            ->where('roles.1.nombre', CatalogoPermisos::ROL_ADMINISTRADOR)
            ->where('roles.1.cantidadUsuarios', 2)
            ->where('roles.1.esBase', true)
            ->where('roles.1.eliminable', false)
            ->where("roles.{$primeroPropio}.nombre", 'Auditor')
            ->where("roles.{$primeroPropio}.eliminable", true)
            ->where('puedeGestionar', true));
    }

    public function test_el_formulario_trae_la_matriz_y_los_sugeridos_de_un_rol_base(): void
    {
        $base = $this->rol(CatalogoPermisos::ROL_ADMINISTRADOR);

        $this->get(route('admin.roles.edit', $base))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Roles/Form')
            ->where('rol.nombre', CatalogoPermisos::ROL_ADMINISTRADOR)
            ->where('sugeridos', CatalogoPermisos::roles()[CatalogoPermisos::ROL_ADMINISTRADOR])
            ->where('matriz.0.area', 'General')
            ->where('matriz.1.modulos.0.clave', 'usuarios')
            ->where('matriz.1.modulos.0.permisos.1.nombre', 'usuarios.gestionar'));

        $this->get(route('admin.roles.create'))->assertInertia(fn (Assert $page) => $page->where('rol', null)->where('sugeridos', null));
    }

    public function test_crear_un_rol_guarda_sus_permisos_y_gestionar_implica_ver(): void
    {
        $this->post(route('admin.roles.store'), [
            'nombre' => 'Supervisor de tienda',
            'descripcion' => 'Administra al personal',
            'permisos' => ['usuarios.gestionar'],
        ])->assertRedirect(route('admin.roles.index'));

        $rol = $this->rol('Supervisor de tienda');
        $this->assertSame('Administra al personal', $rol->descripcion);
        $this->assertEqualsCanonicalizing(
            ['usuarios.ver', 'usuarios.gestionar'],
            $rol->permissions->pluck('name')->all(),
        );
    }

    public function test_valida_nombre_unico_reservado_y_permisos_del_catalogo(): void
    {
        $this->post(route('admin.roles.store'), ['nombre' => CatalogoPermisos::ROL_ADMINISTRADOR])->assertSessionHasErrors('nombre');
        $this->post(route('admin.roles.store'), ['nombre' => CatalogoPermisos::ROL_SUPER])->assertSessionHasErrors('nombre');
        $this->post(route('admin.roles.store'), ['nombre' => 'Nuevo', 'permisos' => ['inventado.ver']])->assertSessionHasErrors('permisos.0');

        $this->assertSame(count(CatalogoPermisos::roles()), Role::query()->count());
    }

    public function test_editar_un_rol_base_cambia_sus_permisos_pero_no_su_nombre(): void
    {
        $base = $this->rol(CatalogoPermisos::ROL_ADMINISTRADOR);

        $this->put(route('admin.roles.update', $base), ['nombre' => 'Otro nombre', 'permisos' => ['roles.ver']])->assertSessionHas('error');
        $this->assertSame(CatalogoPermisos::ROL_ADMINISTRADOR, $base->refresh()->name);

        $this->put(route('admin.roles.update', $base), ['nombre' => CatalogoPermisos::ROL_ADMINISTRADOR, 'descripcion' => 'Sólo accesos', 'permisos' => ['roles.gestionar']])
            ->assertRedirect(route('admin.roles.index'));

        $this->assertEqualsCanonicalizing(['roles.ver', 'roles.gestionar'], $base->refresh()->permissions->pluck('name')->all());
        $this->assertSame('Sólo accesos', $base->descripcion);
    }

    public function test_el_super_administrador_no_se_edita_ni_se_elimina(): void
    {
        $super = $this->rol(CatalogoPermisos::ROL_SUPER);

        $this->put(route('admin.roles.update', $super), ['nombre' => CatalogoPermisos::ROL_SUPER, 'permisos' => []])->assertSessionHas('error');
        $this->delete(route('admin.roles.destroy', $super))->assertSessionHas('error');

        $this->assertSame(count(CatalogoPermisos::permisos()), $super->refresh()->permissions()->count());
    }

    public function test_eliminar_solo_roles_propios_y_sin_usuarios(): void
    {
        $this->delete(route('admin.roles.destroy', $this->rol(CatalogoPermisos::ROL_ADMINISTRADOR)))->assertSessionHas('error');

        $auditor = Role::create(['name' => 'Auditor', 'guard_name' => Administrador::GUARD]);
        $usuario = Administrador::factory()->conRol('Auditor')->create();

        $this->delete(route('admin.roles.destroy', $auditor))->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['name' => 'Auditor']);

        $usuario->syncRoles([CatalogoPermisos::ROL_ADMINISTRADOR]);
        $this->delete(route('admin.roles.destroy', $auditor))->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('roles', ['name' => 'Auditor']);
    }

    public function test_restablecer_devuelve_los_permisos_sugeridos_de_un_rol_base(): void
    {
        $base = $this->rol(CatalogoPermisos::ROL_ADMINISTRADOR);
        $base->syncPermissions(['dashboard.ver']);

        $this->post(route('admin.roles.restablecer', $base))->assertSessionHas('success');
        $this->assertEqualsCanonicalizing(CatalogoPermisos::roles()[CatalogoPermisos::ROL_ADMINISTRADOR], $base->refresh()->permissions->pluck('name')->all());

        $propio = Role::create(['name' => 'Propio', 'guard_name' => Administrador::GUARD]);
        $this->post(route('admin.roles.restablecer', $propio))->assertSessionHas('error');
    }

    public function test_cambiar_los_permisos_de_un_rol_cambia_el_acceso_de_inmediato(): void
    {
        $rol = $this->crearRol('Consulta', ['usuarios.ver']);
        $persona = Administrador::factory()->conRol('Consulta')->create();

        $this->actingAs($persona, Administrador::GUARD)->get(route('admin.administradores.index'))->assertOk();

        $rol->revokePermissionTo('usuarios.ver');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($persona->fresh(), Administrador::GUARD)->get(route('admin.administradores.index'))->assertForbidden();
    }

    public function test_sin_roles_gestionar_solo_se_mira(): void
    {
        $this->actingAsAdmin(CatalogoPermisos::ROL_ADMINISTRADOR);

        $this->get(route('admin.roles.index'))->assertInertia(fn (Assert $page) => $page->where('puedeGestionar', false));
        $this->post(route('admin.roles.store'), ['nombre' => 'X'])->assertForbidden();
        $this->get(route('admin.roles.create'))->assertForbidden();

        $this->crearRol('Consulta', ['dashboard.ver']);
        $this->actingAsAdmin('Consulta');
        $this->get(route('admin.roles.index'))->assertForbidden();
    }

    /**
     * El seeder no pisa lo que se personalizó en la pantalla: a un rol base existente sólo le suma los permisos que
     * acaban de nacer en el catálogo; no le devuelve uno quitado a propósito ni toca los roles propios.
     */
    public function test_el_seeder_no_destruye_los_cambios_y_reparte_los_permisos_nuevos(): void
    {
        $base = $this->rol(CatalogoPermisos::ROL_ADMINISTRADOR);
        $base->revokePermissionTo('usuarios.ver');
        $propio = $this->crearRol('Propio', ['dashboard.ver']);

        // Simula un módulo que llega en una versión nueva: su permiso todavía no existe en la base.
        Permission::findByName('roles.ver', Administrador::GUARD)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seed(RolesYPermisosSeeder::class);

        $base->refresh();
        $this->assertFalse($base->hasPermissionTo('usuarios.ver'), 'Reapareció un permiso quitado a propósito.');
        $this->assertTrue($base->hasPermissionTo('roles.ver'), 'El permiso nuevo no llegó al rol que lo sugiere.');
        $this->assertSame(['dashboard.ver'], $propio->refresh()->permissions->pluck('name')->all());
        $this->assertSame(count(CatalogoPermisos::permisos()), $this->rol(CatalogoPermisos::ROL_SUPER)->permissions()->count());
    }
}
