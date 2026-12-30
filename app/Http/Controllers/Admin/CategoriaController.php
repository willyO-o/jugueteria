<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Actions\GuardarCategoria;
use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoriaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Categorías del catálogo, en árbol de varios niveles. No se pagina: el árbol completo es la pantalla. */
#[Middleware('permiso:categorias')]
class CategoriaController extends Controller
{
    use PaginaParaInertia;

    public function __construct(private readonly GuardarCategoria $guardar) {}

    public function index(ArbolCategorias $arbol): Response
    {
        $conteos = Categoria::query()->withCount('productos')->pluck('productos_count', 'id');

        return Inertia::render('Admin/Categorias/Index', [
            'categorias' => $arbol->enOrden()->map(fn (Categoria $c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'slug' => $c->slug,
                'descripcion' => $c->descripcion,
                'padreId' => $c->categoria_padre_id,
                'nivel' => $c->nivel,
                'ruta' => $c->ruta,
                'orden' => $c->orden,
                'estado' => $c->estado->value,
                'estadoLabel' => $c->estado->etiqueta(),
                'activa' => $c->estado === EstadoRegistro::Activo,
                'imagenUrl' => $c->imagen_url,
                'productos' => (int) ($conteos[$c->id] ?? 0),
            ])->all(),
            'estados' => $this->opciones(EstadoRegistro::cases()),
        ]);
    }

    public function store(CategoriaRequest $request): RedirectResponse
    {
        $categoria = $this->guardar->ejecutar($this->datos($request), imagen: $request->file('imagen'));

        return back()->with('success', "Categoría «{$categoria->nombre}» creada.")->with('creada', ['id' => $categoria->id]);
    }

    public function update(CategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $this->guardar->ejecutar($this->datos($request), $categoria, $request->file('imagen'), $request->boolean('quitar_imagen'));

        return back()->with('success', "Categoría «{$categoria->nombre}» actualizada.");
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        $this->guardar->eliminar($categoria);

        return back()->with('success', "Categoría «{$categoria->nombre}» eliminada.");
    }

    /** @return array<string, mixed> */
    private function datos(CategoriaRequest $request): array
    {
        return [...$request->safe()->except(['imagen', 'quitar_imagen']), 'orden' => $request->integer('orden')];
    }
}
