<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;

/**
 * Campanita del panel: abrir una notificación la marca como leída y lleva a su pantalla; también se pueden
 * marcar todas. Cada uno sólo toca las SUYAS (se buscan dentro de las notificaciones del usuario). Se declara con el
 * permiso de `dashboard`, que tienen todos los roles: es algo personal, no un módulo.
 */
#[Middleware('permiso:dashboard')]
class NotificacionController extends Controller
{
    public function abrir(Request $request, string $notificacion): RedirectResponse
    {
        $aviso = $request->user('admin')->notifications()->whereKey($notificacion)->firstOrFail();
        $aviso->markAsRead();

        // Sólo rutas del propio panel: una URL guardada nunca lleva fuera del sitio.
        $url = (string) ($aviso->data['url'] ?? '');
        $ruta = parse_url($url, PHP_URL_PATH) ?: '';
        $consulta = parse_url($url, PHP_URL_QUERY);

        return str_starts_with($ruta, '/admin')
            ? redirect($ruta.($consulta ? "?{$consulta}" : ''))
            : redirect()->route('admin.dashboard');
    }

    public function leerTodas(Request $request): RedirectResponse
    {
        $request->user('admin')->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
