<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inicio y cierre de sesión del panel (guard `admin`). Aparte del login de la tienda: otra
 * tabla, otra pantalla y ninguna forma de que una cuenta de cliente entre aquí.
 */
class SesionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Admin/Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $entro = Auth::guard('admin')->attempt(
            [...$credenciales, 'estado' => EstadoCuenta::Activo->value],
            $request->boolean('remember'),
        );

        if (! $entro) {
            // Mismo mensaje para «no existe», «clave mala» e «inactiva»: no revela qué correos son del personal.
            throw ValidationException::withMessages(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
        }

        $request->session()->regenerate();
        $request->user('admin')->forceFill(['ultimo_acceso_en' => now()])->saveQuietly();

        return redirect()->intended(route('admin.dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        // Sólo la sesión del panel: si la misma persona tiene abierta su cuenta de la tienda, sigue abierta.
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
