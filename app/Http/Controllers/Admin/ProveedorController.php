<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Compra\Models\Proveedor;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProveedorRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Proveedores. No se eliminan: se inactivan y conservan sus compras. */
#[Middleware('permiso:proveedores')]
class ProveedorController extends Controller
{
    use PaginaParaInertia;

    public function index(Request $request): Response
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $proveedores = Proveedor::query()->withCount('compras')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($qq) => $qq->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('contacto', 'like', "%{$buscar}%")->orWhere('nit', 'like', "{$buscar}%")))
            ->orderBy('nombre')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Proveedores/Index', [
            'proveedores' => collect($proveedores->items())->map(fn (Proveedor $p) => [
                ...$p->only(['id', 'nombre', 'contacto', 'telefono', 'correo', 'nit', 'direccion', 'nota']),
                'estado' => $p->estado->value,
                'estadoLabel' => $p->estado->etiqueta(),
                'activo' => $p->estado === EstadoRegistro::Activo,
                'compras' => $p->compras_count,
            ])->all(),
            'meta' => $this->meta($proveedores),
            'filtros' => ['buscar' => $buscar],
            'estados' => $this->opciones(EstadoRegistro::cases()),
        ]);
    }

    public function store(ProveedorRequest $request): RedirectResponse
    {
        $proveedor = Proveedor::create($request->validated());

        return back()->with('success', "Proveedor «{$proveedor->nombre}» creado.")->with('creada', ['id' => $proveedor->id]);
    }

    public function update(ProveedorRequest $request, Proveedor $proveedor): RedirectResponse
    {
        $proveedor->update($request->validated());

        return back()->with('success', "Proveedor «{$proveedor->nombre}» actualizado.");
    }
}
