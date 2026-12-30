<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Actions\GuardarMarca;
use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Marca;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarcaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

#[Middleware('permiso:marcas')]
class MarcaController extends Controller
{
    use PaginaParaInertia;

    public function __construct(private readonly GuardarMarca $guardar) {}

    public function index(Request $request): Response
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $marcas = Marca::query()->withCount('productos')
            ->when($buscar !== '', fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->orderBy('nombre')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Marcas/Index', [
            'marcas' => collect($marcas->items())->map(fn (Marca $m) => [
                'id' => $m->id,
                'nombre' => $m->nombre,
                'logoUrl' => $m->logo_url,
                'estado' => $m->estado->value,
                'estadoLabel' => $m->estado->etiqueta(),
                'activa' => $m->estado === EstadoRegistro::Activo,
                'productos' => $m->productos_count,
            ])->all(),
            'meta' => $this->meta($marcas),
            'filtros' => ['buscar' => $buscar],
            'estados' => $this->opciones(EstadoRegistro::cases()),
        ]);
    }

    public function store(MarcaRequest $request): RedirectResponse
    {
        $marca = $this->guardar->ejecutar($request->safe(['nombre', 'estado']), logo: $request->file('logo'));

        return back()->with('success', "Marca «{$marca->nombre}» creada.")->with('creada', ['id' => $marca->id]);
    }

    public function update(MarcaRequest $request, Marca $marca): RedirectResponse
    {
        $this->guardar->ejecutar($request->safe(['nombre', 'estado']), $marca, $request->file('logo'), $request->boolean('quitar_logo'));

        return back()->with('success', "Marca «{$marca->nombre}» actualizada.");
    }

    public function destroy(Marca $marca): RedirectResponse
    {
        $this->guardar->eliminar($marca);

        return back()->with('success', "Marca «{$marca->nombre}» eliminada.");
    }
}
