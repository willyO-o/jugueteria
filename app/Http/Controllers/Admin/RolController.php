<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Acceso\Actions\GuardarRol;
use App\Domain\Acceso\Exceptions\RolProtegidoException;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Queries\RolAdminQuery;
use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RolRequest;
use App\Http\Resources\Admin\RolResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * Sistema › Accesos › Roles y permisos: roles dinámicos del panel con su matriz de permisos. Los roles base se
 * siembran solos (`RolesYPermisosSeeder`); aquí se crean otros, se ajustan los permisos de cualquiera (salvo el
 * súper administrador) y se restablecen los sugeridos de un rol base. Las reglas viven en {@see GuardarRol}.
 */
#[Middleware('permiso:roles')]
class RolController extends Controller
{
    public function __construct(private readonly GuardarRol $guardar) {}

    public function index(Request $request, RolAdminQuery $query): Response
    {
        return Inertia::render('Admin/Roles/Index', [
            'roles' => RolResource::collection($query->builder()->get())->resolve(),
            'totalPermisos' => count(CatalogoPermisos::permisos()),
            'puedeGestionar' => (bool) $request->user('admin')->can('roles.gestionar'),
        ]);
    }

    public function create(): Response
    {
        return $this->formulario(null);
    }

    public function store(RolRequest $request): RedirectResponse
    {
        $rol = $this->guardar->ejecutar($request->datosRol());

        return redirect()->route('admin.roles.index')->with('success', "Rol «{$rol->name}» creado.");
    }

    public function edit(Role $rol): Response
    {
        return $this->formulario($this->delPanel($rol));
    }

    public function update(RolRequest $request, Role $rol): RedirectResponse
    {
        try {
            $this->guardar->ejecutar($request->datosRol(), $this->delPanel($rol));
        } catch (RolProtegidoException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return redirect()->route('admin.roles.index')->with('success', "Rol «{$request->datosRol()['nombre']}» actualizado.");
    }

    public function destroy(Role $rol): RedirectResponse
    {
        try {
            $this->guardar->eliminar($this->delPanel($rol));
        } catch (RolProtegidoException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return redirect()->route('admin.roles.index')->with('success', "Rol «{$rol->name}» eliminado.");
    }

    public function restablecer(Role $rol): RedirectResponse
    {
        try {
            $this->guardar->restablecer($this->delPanel($rol));
        } catch (RolProtegidoException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return back()->with('success', "Se restablecieron los permisos sugeridos de «{$rol->name}».");
    }

    private function formulario(?Role $rol): Response
    {
        $rol?->load('permissions:id,name');

        return Inertia::render('Admin/Roles/Form', [
            'rol' => $rol !== null
                ? (new RolResource($rol->loadCount('permissions')->setAttribute('usuarios_count', GuardarRol::usuariosCon($rol))))->resolve()
                : null,
            'matriz' => CatalogoPermisos::matriz(),
            // Lo que sugiere el catálogo para un rol base: el formulario lo marca y ofrece restablecerlo.
            'sugeridos' => $rol !== null && CatalogoPermisos::esRolBase($rol->name) ? CatalogoPermisos::roles()[$rol->name] : null,
        ]);
    }

    /** Los roles de otro guard (si algún día existen) no se gestionan desde el panel. */
    private function delPanel(Role $rol): Role
    {
        abort_unless($rol->guard_name === Administrador::GUARD, 404);

        return $rol;
    }
}
