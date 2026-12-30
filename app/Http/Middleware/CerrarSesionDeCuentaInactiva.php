<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inactivar una cuenta (cliente o administrador) también cierra sus sesiones ya abiertas: en su
 * siguiente petición se le saca y vuelve a la pantalla de acceso de su área. Sólo mira la sesión
 * del guard (sin consultas extra: el usuario ya se carga para autenticar).
 */
class CerrarSesionDeCuentaInactiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuarioTienda = Auth::guard('web')->user();
        if ($usuarioTienda !== null && ! $usuarioTienda->estaActiva()) {
            Auth::guard('web')->logout();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Tu cuenta está inactiva. Escríbenos si crees que es un error.']);
        }

        $administrador = Auth::guard('admin')->user();
        if ($administrador !== null && ! $administrador->estaActivo()) {
            Auth::guard('admin')->logout();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'Tu cuenta está inactiva. Contacta al administrador.']);
        }

        return $next($request);
    }
}
