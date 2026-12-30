<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Acceso\Actions\GuardarAdministrador;
use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Exceptions\AdministradorProtegidoException;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Queries\AdministradorAdminQuery;
use App\Domain\Acceso\Queries\RolAdminQuery;
use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdministradorRequest;
use App\Http\Resources\Admin\AdministradorResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Personal del panel (Sistema › Usuarios del panel). Alta y edición comparten un modal del
 * listado. No se elimina: se inactiva (pierde el acceso, conserva su historial).
 */
#[Middleware('permiso:usuarios')]
class AdministradorController extends Controller
{
    public function __construct(private readonly GuardarAdministrador $guardar) {}

    public function index(Request $request, AdministradorAdminQuery $query, RolAdminQuery $roles): Response
    {
        $filtros = [
            'buscar' => $request->string('buscar')->toString() ?: null,
            'estado' => $request->string('estado')->toString() ?: null,
            'rol' => $request->string('rol')->toString() ?: null,
        ];

        $administradores = $query->conFiltros($filtros)->paginate(
            AdministradorAdminQuery::POR_PAGINA,
            ['*'],
            'page',
            (int) $request->integer('page', 1),
        )->withQueryString();

        return Inertia::render('Admin/Administradores/Index', [
            'administradores' => AdministradorResource::collection($administradores->items())->resolve(),
            'meta' => [
                'current_page' => $administradores->currentPage(),
                'last_page' => $administradores->lastPage(),
                'per_page' => $administradores->perPage(),
                'total' => $administradores->total(),
                'from' => $administradores->firstItem(),
                'to' => $administradores->lastItem(),
            ],
            'resumen' => $query->resumen(),
            'filtros' => $filtros,
            'filterOptions' => [
                'estados' => array_map(fn (EstadoCuenta $e) => ['value' => $e->value, 'label' => $e->etiqueta()], EstadoCuenta::cases()),
                // Roles dinámicos (los base + los creados en Roles y permisos), con su descripción.
                'roles' => $roles->opciones(),
            ],
            // Sólo un super administrador puede dar o quitar ese rol (lo hace valer GuardarAdministrador).
            'puedeAsignarSuper' => (bool) $request->user('admin')->hasRole(CatalogoPermisos::ROL_SUPER),
            'rolSuper' => CatalogoPermisos::ROL_SUPER,
        ]);
    }

    public function store(AdministradorRequest $request): RedirectResponse
    {
        try {
            $administrador = $this->guardar->ejecutar($request->datosAdministrador(), actor: $request->user('admin'));
        } catch (AdministradorProtegidoException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return back()->with('success', "«{$administrador->nombre}» ya puede entrar al panel.");
    }

    public function update(AdministradorRequest $request, Administrador $administrador): RedirectResponse
    {
        try {
            $this->guardar->ejecutar($request->datosAdministrador(), $administrador, $request->user('admin'));
        } catch (AdministradorProtegidoException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return back()->with('success', "«{$administrador->nombre}» actualizado.");
    }

    public function toggle(Request $request, Administrador $administrador): RedirectResponse
    {
        try {
            $actualizado = $this->guardar->alternarEstado($administrador, $request->user('admin'));
        } catch (AdministradorProtegidoException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return back()->with('success', "«{$actualizado->nombre}» ahora está {$actualizado->estado->etiqueta()}.");
    }
}
