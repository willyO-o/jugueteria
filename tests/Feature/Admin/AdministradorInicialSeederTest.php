<?php

namespace Tests\Feature\Admin;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Database\Seeders\AdministradorInicialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministradorInicialSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $iniciarSesionAdmin = false;

    public function test_crea_el_super_administrador_inicial_que_puede_entrar_al_panel(): void
    {
        $this->seed(AdministradorInicialSeeder::class);

        $administrador = Administrador::query()->where('email', AdministradorInicialSeeder::EMAIL)->sole();
        $this->assertTrue($administrador->hasRole(CatalogoPermisos::ROL_SUPER));

        $this->post(route('admin.login.store'), ['email' => AdministradorInicialSeeder::EMAIL, 'password' => AdministradorInicialSeeder::PASSWORD_INICIAL])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_en_produccion_siembra_los_roles_pero_no_la_cuenta_con_contrasena_conocida(): void
    {
        $this->app['env'] = 'production';

        // Directo, sin `db:seed`: en producción ese comando pide confirmación por consola.
        $this->app->make(AdministradorInicialSeeder::class)->setContainer($this->app)->run();

        $this->assertDatabaseCount('administrador', 0);
        $this->assertDatabaseHas('roles', ['name' => CatalogoPermisos::ROL_SUPER]);
    }

    public function test_al_repetirse_no_duplica_ni_repone_una_contrasena_ya_cambiada(): void
    {
        $this->seed(AdministradorInicialSeeder::class);
        Administrador::query()->sole()->update(['password' => 'otra-clave-123']);

        $this->seed(AdministradorInicialSeeder::class);

        $administrador = Administrador::query()->sole();
        $this->assertTrue(Hash::check('otra-clave-123', $administrador->password));
    }
}
