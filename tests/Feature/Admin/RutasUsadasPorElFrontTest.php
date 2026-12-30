<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Una página del panel que llama `route('admin.algo')` con un nombre que ya no existe rompe
 * el render completo (pantalla en blanco): Ziggy lanza un error en el cliente. Este test
 * cruza todos los nombres usados en el front del panel con las rutas reales.
 */
class RutasUsadasPorElFrontTest extends TestCase
{
    protected bool $iniciarSesionAdmin = false;

    public function test_todo_route_admin_del_front_existe(): void
    {
        $existentes = collect(Route::getRoutes()->getRoutesByName())->keys()->all();
        $inexistentes = [];

        $archivos = (new Finder)->files()->in([
            base_path('resources/js/Pages/Admin'),
            base_path('resources/js/Components/Admin'),
            base_path('resources/js/Layouts'),
        ])->name('*.vue')->name('*.js');

        foreach ($archivos as $archivo) {
            // `route('admin.x')` en las páginas y `routeName: 'admin.x'` en la configuración del sidebar.
            preg_match_all("/(?:route\(\s*|routeName:\s*)['\"](admin\.[a-z0-9.\-]+)['\"]/", $archivo->getContents(), $coincidencias);

            foreach ($coincidencias[1] as $nombre) {
                if (! in_array($nombre, $existentes, true)) {
                    $inexistentes[] = $archivo->getRelativePathname().' → '.$nombre;
                }
            }
        }

        $this->assertSame([], $inexistentes, 'Nombres de ruta usados en el front del panel que no existen.');
    }

    /**
     * El caso inverso: un controlador que renderiza `Inertia::render('Admin/X/Index')` sin que
     * exista `Pages/Admin/X/Index.vue` responde 200 y deja la pantalla en blanco en el navegador.
     * Sólo cuenta los nombres literales; los que se arman en tiempo de ejecución no se pueden cruzar.
     */
    public function test_toda_pagina_inertia_que_renderiza_un_controlador_del_panel_existe(): void
    {
        $faltantes = [];
        $controladores = (new Finder)->files()->in(base_path('app/Http/Controllers/Admin'))->name('*.php');

        foreach ($controladores as $controlador) {
            // Cierra con `,` o `)`: un nombre concatenado (`'Admin/X/'.Str::studly($tab)`) no es literal.
            preg_match_all("/Inertia::render\(\s*'(Admin\/[A-Za-z0-9\/]+)'\s*[,)]/", $controlador->getContents(), $coincidencias);

            foreach ($coincidencias[1] as $pagina) {
                if (! file_exists(base_path("resources/js/Pages/{$pagina}.vue"))) {
                    $faltantes[] = $controlador->getRelativePathname().' → '.$pagina;
                }
            }
        }

        $this->assertSame([], $faltantes, 'Controladores del panel que renderizan una página Vue inexistente.');
    }
}
