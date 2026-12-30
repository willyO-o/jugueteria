<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Inicio del panel. Por ahora sólo cuentas; los indicadores del negocio se suman con cada módulo. */
#[Middleware('permiso:dashboard')]
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'resumen' => [
                'usuarios' => User::query()->where('estado', EstadoCuenta::Activo->value)->count(),
                'administradores' => Administrador::query()->activos()->count(),
            ],
        ]);
    }
}
