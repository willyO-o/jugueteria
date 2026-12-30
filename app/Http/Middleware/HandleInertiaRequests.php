<?php

namespace App\Http\Middleware;

use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Domain\Tienda\Models\Empresa;
use App\Domain\Tienda\Services\Carrito;
use App\Support\Celular;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $esAdmin = $request->is('admin', 'admin/*');

        return [
            ...parent::share($request),
            'auth' => [
                // Cuenta pública. En el panel no se comparte: allí manda el guard `admin`.
                'user' => $esAdmin ? null : $request->user(),
                // Permisos del administrador con sesión (slug => true); el sidebar los usa para
                // ocultar lo que no puede ver. La autorización real es del servidor.
                'can' => $esAdmin ? $this->permisosDelAdministrador($request) : null,
            ],
            'seo' => [
                'siteName' => fn () => $this->marca()['nombre'],
                'baseUrl' => rtrim(config('app.url'), '/'),
                'canonical' => $request->url(),
                'locale' => str_replace('_', '-', app()->getLocale()),
            ],
            // Identidad de marca: sale de la fila única de `empresa`.
            'marca' => fn () => $this->marca(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                // Alta hecha desde un modal incrustado en otra pantalla: la pantalla necesita el id nuevo
                // para seleccionarlo (ver `.ai/rules/forms.md`).
                'creada' => fn () => $request->session()->get('creada'),
            ],
            // Cabecera y pie de la tienda pública.
            'tienda' => $esAdmin ? null : fn () => $this->tienda(),
            'carrito' => $esAdmin ? null : fn () => ['unidades' => app(Carrito::class)->unidades()],
            // Contexto del layout del panel; sólo se resuelve en rutas /admin.
            'admin' => $esAdmin ? $this->contextoAdmin($request) : null,
        ];
    }

    /**
     * Usuario del panel y su campanita.
     *
     * @return array<string, mixed>|null
     */
    private function contextoAdmin(Request $request): ?array
    {
        $administrador = $request->user('admin');

        if ($administrador === null) {
            return null;
        }

        return [
            'user' => [
                'name' => $administrador->nombre,
                'email' => $administrador->email,
                'role' => $administrador->getRoleNames()->implode(' · ') ?: 'Sin rol',
                'initials' => $administrador->iniciales(),
            ],
            // Dos consultas acotadas sobre `notifications(notifiable_type, notifiable_id)`.
            'notifications' => $administrador->notifications()
                ->latest()
                ->limit(8)
                ->get(['id', 'data', 'read_at', 'created_at'])
                ->map(fn ($aviso): array => [
                    'id' => $aviso->id,
                    'type' => (string) ($aviso->data['tipo'] ?? 'system'),
                    'title' => (string) ($aviso->data['titulo'] ?? ''),
                    'body' => $aviso->data['cuerpo'] ?? null,
                    'time' => $aviso->created_at?->diffForHumans(),
                    'read' => $aviso->read_at !== null,
                ])
                ->values()
                ->all(),
            'unreadCount' => $administrador->unreadNotifications()->count(),
            // Resultados extra del buscador Ctrl+K (además de la navegación): los suman los módulos.
            'search' => [],
        ];
    }

    /**
     * @return array<string, bool>|null
     */
    private function permisosDelAdministrador(Request $request): ?array
    {
        $administrador = $request->user('admin');

        if ($administrador === null) {
            return null;
        }

        $permisos = $administrador->hasRole(CatalogoPermisos::ROL_SUPER)
            ? CatalogoPermisos::permisos()
            : $administrador->getAllPermissions()->pluck('name')->all();

        return array_fill_keys($permisos, true);
    }

    /**
     * Identidad de marca (nombre + logos + favicon).
     *
     * @return array{nombre: string, logoUrl: ?string, logoOscuroUrl: ?string, faviconUrl: ?string}
     */
    private function marca(): array
    {
        $empresa = Empresa::actual();

        return [
            'nombre' => $empresa->nombre_comercial ?: (string) config('app.name'),
            'logoUrl' => $empresa->logo_url,
            'logoOscuroUrl' => $empresa->logo_oscuro_url,
            'faviconUrl' => $empresa->favicon_url,
        ];
    }

    /**
     * Categorías activas y datos de contacto.
     *
     * @return array<string, mixed>
     */
    private function tienda(): array
    {
        $empresa = Empresa::actual();

        return [
            'categorias' => app(ArbolCategorias::class)->publico(),
            'eslogan' => $empresa->eslogan,
            'whatsappUrl' => Celular::enlaceWhatsapp($empresa->whatsapp, '¡Hola! Tengo una consulta.'),
            'telefono' => $empresa->telefono,
            'correo' => $empresa->correo_contacto,
            'direccion' => $empresa->direccion,
            'horario' => $empresa->horario_atencion,
            'mensajeEntrega' => $empresa->mensaje_entrega,
            'redes' => (object) ($empresa->redes_sociales ?? []),
        ];
    }
}
