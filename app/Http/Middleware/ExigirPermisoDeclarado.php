<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierre por defecto del panel: toda ruta del grupo `admin` debe declarar su permiso en el controlador
 * (`#[Middleware('permiso:{modulo}')]`, ver {@see AutorizarPermisoAdmin}). Si un controlador nuevo lo olvida, la
 * ruta responde 403 en vez de quedar abierta a cualquiera con sesión. Sólo el cierre de sesión está exento.
 */
class ExigirPermisoDeclarado
{
    /** @var list<string> rutas del panel que sólo piden sesión. */
    public const EXENTAS = ['admin.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $ruta = $request->route();

        if ($ruta !== null
            && ! in_array($ruta->getName(), self::EXENTAS, true)
            && AutorizarPermisoAdmin::permisosDeRuta($ruta, $request->method()) === []) {
            abort(403, 'Esta sección no declara su permiso.');
        }

        return $next($request);
    }
}
