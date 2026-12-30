<?php

namespace App\Http\Middleware;

use App\Domain\Acceso\Support\CatalogoPermisos;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Rutas;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autoriza una acción del panel según el permiso que DECLARA SU CONTROLADOR, con el atributo nativo de
 * Laravel 13 (alias {@see self::ALIAS}):
 *
 *     #[Middleware('permiso:pedidos')]        // en la clase: todo el controlador es del módulo «pedidos»
 *     class PedidoController { ... }
 *
 * Con un MÓDULO, GET pide `{modulo}.ver` y todo lo que escribe (más las acciones `create`/`edit`, que abren un
 * formulario) pide `{modulo}.gestionar`; un módulo de sólo lectura ({@see CatalogoPermisos::MODULOS_SOLO_VER})
 * pide siempre `.ver`. Con un PERMISO EXACTO (lleva punto: `permiso:gastos.anular`), pide ése tal cual — útil en
 * un método concreto, y se suma al del módulo de la clase (Laravel combina ambos).
 *
 * Así las rutas quedan limpias (sin un `can:` por ruta) y el permiso vive junto al código que protege. El grupo
 * del panel lleva además {@see ExigirPermisoDeclarado}: una ruta cuyo controlador no declara permiso da 403, no
 * queda abierta por olvido. `AutorizacionAdminTest` recorre todas las rutas y lo comprueba también.
 */
class AutorizarPermisoAdmin
{
    public const ALIAS = 'permiso';

    public function handle(Request $request, Closure $next, string $declarado): Response
    {
        $permiso = self::resolver($declarado, $request->method(), $request->route()?->getActionMethod());

        if (! $request->user('admin')?->can($permiso)) {
            abort(403, 'No tienes permiso para esta sección.');
        }

        return $next($request);
    }

    /** El permiso concreto que pide una declaración (`pedidos` o `gastos.anular`) para un método HTTP y una acción. */
    public static function resolver(string $declarado, string $metodoHttp, ?string $accion = null): string
    {
        if (str_contains($declarado, '.')) {
            return $declarado;
        }

        $escribe = ! in_array(strtoupper($metodoHttp), ['GET', 'HEAD'], true)
            || in_array($accion, ['create', 'edit'], true);

        $soloVer = in_array($declarado, CatalogoPermisos::MODULOS_SOLO_VER, true);

        return $declarado.'.'.($escribe && ! $soloVer ? 'gestionar' : 'ver');
    }

    /**
     * Todos los permisos que exige una ruta (uno por cada `permiso:*` de su controlador, de clase y de método).
     *
     * @return list<string>
     */
    public static function permisosDeRuta(Route $ruta, string $metodoHttp): array
    {
        $permisos = [];

        foreach ($ruta->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, self::ALIAS.':')) {
                $permisos[] = self::resolver(substr($middleware, strlen(self::ALIAS) + 1), $metodoHttp, $ruta->getActionMethod());
            }
        }

        return $permisos;
    }

    /**
     * El permiso principal que exige la ruta con ese nombre (el del módulo de su controlador), o `null` si no
     * declara ninguno o no existe. Lo usan el menú y sus tests para que un ítem visible nunca dé 403.
     */
    public static function permisoPara(string $nombreRuta, string $metodoHttp): ?string
    {
        $ruta = Rutas::getRoutes()->getByName($nombreRuta);

        return $ruta === null ? null : (self::permisosDeRuta($ruta, $metodoHttp)[0] ?? null);
    }
}
