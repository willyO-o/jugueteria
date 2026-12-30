<?php

namespace Tests\Feature\Admin;

use App\Domain\Acceso\Models\Administrador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SesionAdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $iniciarSesionAdmin = false;

    public function test_el_login_del_panel_se_muestra_sin_sesion(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/Login'));
    }

    public function test_sin_sesion_el_panel_manda_al_login_del_panel_no_al_de_la_tienda(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.roles.index'))->assertRedirect(route('admin.login'));
    }

    public function test_un_administrador_activo_entra_y_queda_registrado_su_ultimo_acceso(): void
    {
        $administrador = Administrador::factory()->create();

        $this->post(route('admin.login.store'), ['email' => $administrador->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($administrador, 'admin');
        $this->assertNotNull($administrador->refresh()->ultimo_acceso_en);
    }

    public function test_credenciales_incorrectas_no_entran(): void
    {
        $administrador = Administrador::factory()->create();

        $this->post(route('admin.login.store'), ['email' => $administrador->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_un_administrador_inactivo_no_puede_entrar(): void
    {
        $administrador = Administrador::factory()->inactivo()->create();

        $this->post(route('admin.login.store'), ['email' => $administrador->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_una_cuenta_de_cliente_no_entra_al_panel(): void
    {
        $cliente = User::factory()->create(['email' => 'cliente@example.com']);

        $this->post(route('admin.login.store'), ['email' => $cliente->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_una_sesion_de_cliente_no_da_acceso_al_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_inactivar_a_un_administrador_le_cierra_la_sesion_abierta(): void
    {
        $administrador = Administrador::factory()->conRol('Super administrador')->create();
        $this->actingAs($administrador, 'admin')->get(route('admin.dashboard'))->assertOk();

        $administrador->update(['estado' => 'INACTIVO']);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_inactivar_a_un_cliente_le_cierra_la_sesion_de_la_tienda(): void
    {
        $cuenta = User::factory()->create();
        $this->actingAs($cuenta)->get(route('dashboard'))->assertOk();

        $cuenta->forceFill(['estado' => 'INACTIVO'])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cerrar_sesion_del_panel(): void
    {
        $administrador = Administrador::factory()->conRol('Super administrador')->create();

        $this->actingAs($administrador, 'admin')
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_con_sesion_del_panel_el_login_redirige_al_dashboard(): void
    {
        $this->actingAs(Administrador::factory()->conRol('Super administrador')->create(), 'admin')
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
