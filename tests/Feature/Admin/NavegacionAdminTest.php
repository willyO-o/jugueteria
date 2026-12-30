<?php

namespace Tests\Feature\Admin;

use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Http\Middleware\AutorizarPermisoAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El sidebar y las pestañas de sección (`adminNavigation.js`) declaran a mano el permiso de
 * cada pantalla para ocultar lo que un rol no puede ver; el servidor lo aplica aparte
 * (`AutorizarPermisoAdmin`). Si los dos discrepan, un ítem aparece y da 403, o desaparece
 * uno al que sí se puede entrar. Este test los cruza. La existencia de cada `routeName`
 * la cubre `RutasUsadasPorElFrontTest`.
 */
class NavegacionAdminTest extends TestCase
{
    use RefreshDatabase;

    /** El archivo sin comentarios, para no confundir la documentación con la configuración. */
    private function configuracionDelSidebar(): string
    {
        $js = file_get_contents(base_path('resources/js/Components/Admin/Navigation/adminNavigation.js'));

        return preg_replace(['#/\*.*?\*/#s', '#//[^\n]*#'], '', $js);
    }

    public function test_el_permiso_de_cada_pantalla_del_sidebar_es_el_que_exige_el_servidor(): void
    {
        $revisadas = 0;
        $discrepancias = [];

        foreach (explode("\n", $this->configuracionDelSidebar()) as $linea) {
            if (! preg_match("/routeName:\s*'([^']+)'.*permission:\s*'([^']+)'/", $linea, $c)) {
                continue;
            }

            $revisadas++;
            $exigido = AutorizarPermisoAdmin::permisoPara($c[1], 'GET');

            if ($exigido !== $c[2]) {
                $discrepancias[] = "{$c[1]}: el sidebar declara {$c[2]} y el servidor exige ".($exigido ?? 'ninguno');
            }
        }

        $this->assertGreaterThan(2, $revisadas, 'No se pudo leer la configuración del sidebar.');
        $this->assertSame([], $discrepancias);
    }

    public function test_todo_permiso_declarado_en_el_sidebar_existe_en_el_catalogo(): void
    {
        preg_match_all("/permission:\s*(?:'([^']+)'|\[([^\]]*)\])/", $this->configuracionDelSidebar(), $coincidencias, PREG_SET_ORDER);

        $declarados = [];

        foreach ($coincidencias as $c) {
            if ($c[1] !== '') {
                $declarados[] = $c[1];
            } else {
                preg_match_all("/'([^']+)'/", $c[2], $lista);
                array_push($declarados, ...$lista[1]);
            }
        }

        $this->assertNotEmpty($declarados);
        $this->assertSame([], array_values(array_diff($declarados, CatalogoPermisos::permisos())));
    }

    public function test_ninguna_pantalla_aparece_dos_veces_en_el_sidebar(): void
    {
        preg_match_all("/routeName:\s*'([^']+)'/", $this->configuracionDelSidebar(), $c);

        $this->assertSame([], array_values(array_diff_assoc($c[1], array_unique($c[1]))));
    }
}
