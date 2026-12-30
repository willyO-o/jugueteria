<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Tienda\Actions\GuardarEmpresa;
use App\Domain\Tienda\Models\Empresa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmpresaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Nombre, logo y contacto de la tienda. */
#[Middleware('permiso:configuracion')]
class ConfiguracionController extends Controller
{
    public function edit(): Response
    {
        $empresa = Empresa::actual();

        return Inertia::render('Admin/Configuracion/General', [
            'empresa' => [
                ...$empresa->only(['nombre_comercial', 'eslogan', 'whatsapp', 'telefono', 'correo_contacto', 'direccion', 'horario_atencion', 'mensaje_entrega', 'meta_descripcion']),
                'facebook' => $empresa->redes_sociales['facebook'] ?? null,
                'instagram' => $empresa->redes_sociales['instagram'] ?? null,
                'tiktok' => $empresa->redes_sociales['tiktok'] ?? null,
                'logoUrl' => $empresa->logo_url,
                'faviconUrl' => $empresa->favicon_url,
            ],
        ]);
    }

    public function update(EmpresaRequest $request, GuardarEmpresa $guardar): RedirectResponse
    {
        $guardar->ejecutar(
            $request->safe()->except(['logo', 'favicon', 'quitar_logo', 'quitar_favicon']),
            ['logo' => $request->file('logo'), 'favicon' => $request->file('favicon')],
            ['logo' => $request->boolean('quitar_logo'), 'favicon' => $request->boolean('quitar_favicon')],
        );

        return back()->with('success', 'Configuración guardada.');
    }
}
