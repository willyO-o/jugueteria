<?php

namespace Tests\Feature\Admin;

use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Http\Middleware\AutorizarPermisoAdmin;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AutorizacionAdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $iniciarSesionAdmin = false;

    public function test_toda_ruta_del_panel_esta_cubierta_por_un_permiso_que_existe_en_el_catalogo(): void
    {
        $sinModulo = [];
        $permisosInexistentes = [];

        foreach (Route::getRoutes() as $ruta) {
            $nombre = (string) $ruta->getName();

            // El acceso y el cierre de sesión sólo piden (o no piden) sesión, no un permiso de módulo.
            if (! str_starts_with($nombre, 'admin.') || in_array($nombre, ['admin.login', 'admin.login.store', 'admin.logout'], true)) {
                continue;
            }

            $permiso = AutorizarPermisoAdmin::permisoPara($nombre, $ruta->methods()[0]);

            if ($permiso === null) {
                $sinModulo[] = $nombre;
            } elseif (! in_array($permiso, CatalogoPermisos::permisos(), true)) {
                $permisosInexistentes[] = "{$nombre} → {$permiso}";
            }
        }

        $this->assertSame([], $sinModulo, "Rutas del panel cuyo controlador no declara su permiso (agrega #[Middleware('permiso:{modulo}')] a la clase).");
        $this->assertSame([], $permisosInexistentes, 'Permisos que no existen en CatalogoPermisos.');
    }

    public function test_get_pide_ver_y_lo_que_escribe_pide_gestionar(): void
    {
        $this->assertSame('roles.ver', AutorizarPermisoAdmin::resolver('roles', 'GET', 'index'));
        $this->assertSame('roles.gestionar', AutorizarPermisoAdmin::resolver('roles', 'GET', 'create'));
        $this->assertSame('roles.gestionar', AutorizarPermisoAdmin::resolver('roles', 'DELETE', 'destroy'));
        $this->assertSame('dashboard.ver', AutorizarPermisoAdmin::resolver('dashboard', 'POST'), 'Un módulo de sólo lectura nunca pide gestionar.');
        $this->assertSame('publicaciones.moderar', AutorizarPermisoAdmin::resolver('publicaciones.moderar', 'POST'), 'Un permiso exacto se pide tal cual.');

        $this->assertSame('roles.ver', AutorizarPermisoAdmin::permisoPara('admin.roles.index', 'GET'));
        $this->assertSame('roles.gestionar', AutorizarPermisoAdmin::permisoPara('admin.roles.create', 'GET'));
        $this->assertSame('usuarios.gestionar', AutorizarPermisoAdmin::permisoPara('admin.administradores.toggle', 'PUT'));
        $this->assertSame('dashboard.ver', AutorizarPermisoAdmin::permisoPara('admin.dashboard', 'GET'));
        $this->assertNull(AutorizarPermisoAdmin::permisoPara('storefront.home', 'GET'));
    }

    public function test_el_seeder_crea_los_roles_y_permisos_y_es_idempotente(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $this->seed(RolesYPermisosSeeder::class);

        $this->assertSame(count(CatalogoPermisos::permisos()), Permission::query()->where('guard_name', 'admin')->count());
        $this->assertSame(count(CatalogoPermisos::roles()), Role::query()->where('guard_name', 'admin')->count());
    }

    public function test_un_rol_solo_entra_a_lo_que_sus_permisos_le_dan(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $this->crearRol('Consulta', ['dashboard.ver', 'usuarios.ver']);
        $this->actingAsAdmin('Consulta');

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.administradores.index'))->assertOk();
        $this->post(route('admin.administradores.store'), [])->assertForbidden();
        $this->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_el_administrador_no_gestiona_al_personal_pero_el_super_si(): void
    {
        $this->seed(RolesYPermisosSeeder::class);

        $this->actingAsAdmin(CatalogoPermisos::ROL_ADMINISTRADOR);
        $this->get(route('admin.administradores.index'))->assertOk();
        $this->post(route('admin.administradores.store'), [])->assertForbidden();

        $this->actingAsAdmin(CatalogoPermisos::ROL_SUPER);
        $this->post(route('admin.administradores.store'), [])->assertSessionHasErrors('nombre');
    }

    /**
     * Cada controlador del panel declara su módulo UNA vez, con el atributo nativo de Laravel; las rutas no llevan
     * `can:`. Mismo módulo para todas sus acciones: GET ve, lo demás gestiona.
     */
    public function test_el_permiso_lo_declara_el_controlador_no_la_ruta(): void
    {
        foreach (Route::getRoutes() as $ruta) {
            if (str_starts_with((string) $ruta->getName(), 'admin.')) {
                $this->assertSame([], array_values(array_filter($ruta->middleware(), fn ($m) => is_string($m) && (str_starts_with($m, 'can:') || str_starts_with($m, 'permiso:')))),
                    "La ruta {$ruta->getName()} declara su permiso en web.php: va en su controlador.");
            }
        }

        $this->assertContains('permiso:roles', Route::getRoutes()->getByName('admin.roles.index')->gatherMiddleware());
    }

    /** Cierre por defecto: una ruta del panel cuyo controlador no declara permiso responde 403 aunque haya sesión. */
    public function test_una_ruta_del_panel_sin_permiso_declarado_queda_cerrada(): void
    {
        Route::middleware(['web', 'auth:admin', 'admin.permiso'])->get('/admin/zz-sin-permiso', fn () => 'abierta')->name('admin.zz-sin-permiso');
        Route::getRoutes()->refreshNameLookups();

        $this->seed(RolesYPermisosSeeder::class);
        $this->actingAsAdmin(CatalogoPermisos::ROL_SUPER);

        $this->get('/admin/zz-sin-permiso')->assertForbidden();
    }

    /** Todo módulo del catálogo tiene nombre y área para la pantalla de roles, y todo permiso aparece en la matriz. */
    public function test_el_catalogo_describe_todos_sus_modulos_y_la_matriz_los_cubre(): void
    {
        $modulos = [...CatalogoPermisos::MODULOS, ...CatalogoPermisos::MODULOS_SOLO_VER];

        $this->assertEqualsCanonicalizing($modulos, array_keys(CatalogoPermisos::modulos()));

        foreach (CatalogoPermisos::modulos() as $clave => $modulo) {
            $this->assertContains($modulo['area'], CatalogoPermisos::AREAS, "Área desconocida para «{$clave}».");
        }

        $enLaMatriz = collect(CatalogoPermisos::matriz())->flatMap(fn ($area) => $area['modulos'])->flatMap(fn ($m) => array_column($m['permisos'], 'nombre'))->all();
        $this->assertEqualsCanonicalizing(CatalogoPermisos::permisos(), $enLaMatriz);

        foreach (CatalogoPermisos::roles() as $rol => $permisos) {
            $this->assertSame([], array_diff($permisos, CatalogoPermisos::permisos()), "El rol {$rol} sugiere permisos que no existen.");
            $this->assertArrayHasKey($rol, CatalogoPermisos::descripcionesDeRoles());
        }
    }
}
