<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Queries\ProductoAdminQuery;
use App\Domain\Compra\Actions\AnularCompra;
use App\Domain\Compra\Actions\GuardarCompra;
use App\Domain\Compra\Actions\RecibirCompra;
use App\Domain\Compra\Enums\EstadoCompra;
use App\Domain\Compra\Models\Compra;
use App\Domain\Compra\Models\CompraItem;
use App\Domain\Compra\Models\Proveedor;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompraRequest;
use App\Support\FiltroDeFechas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Compras a proveedores: se arman en borrador y al recibirlas entra el stock. */
#[Middleware('permiso:compras')]
class CompraController extends Controller
{
    use PaginaParaInertia;

    public function index(Request $request): Response
    {
        $filtros = [
            'buscar' => $request->string('buscar')->trim()->toString() ?: null,
            'estado' => $request->string('estado')->toString() ?: null,
            'desde' => $request->string('desde')->toString() ?: null,
            'hasta' => $request->string('hasta')->toString() ?: null,
        ];
        $estado = EstadoCompra::tryFrom((string) $filtros['estado']);

        $compras = Compra::query()->with('proveedor:id,nombre')->withSum('items as unidades', 'cantidad')
            ->when($filtros['buscar'], fn ($q, $b) => $q->where(fn ($qq) => $qq->where('numero', 'like', "%{$b}%")
                ->orWhere('numero_documento', 'like', "%{$b}%")
                ->orWhereIn('proveedor_id', Proveedor::query()->select('id')->where('nombre', 'like', "%{$b}%"))))
            ->when($estado, fn ($q) => $q->where('estado', $estado->value))
            ->when(FiltroDeFechas::inicio($filtros['desde']), fn ($q, $f) => $q->where('fecha', '>=', substr($f, 0, 10)))
            ->when(FiltroDeFechas::fin($filtros['hasta']), fn ($q, $f) => $q->where('fecha', '<=', $f))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Compras/Index', [
            'compras' => collect($compras->items())->map(fn (Compra $c) => [...$this->cabecera($c), 'unidades' => (int) $c->unidades])->all(),
            'meta' => $this->meta($compras),
            'filtros' => $filtros,
            'estados' => $this->opciones(EstadoCompra::cases()),
        ]);
    }

    public function create(): Response
    {
        return $this->formulario();
    }

    public function store(CompraRequest $request, GuardarCompra $guardar): RedirectResponse
    {
        $compra = $guardar->ejecutar($request->safe()->except('items'), $request->validated('items'), $request->user('admin'));

        return redirect()->route('admin.compras.show', $compra)->with('success', "Compra {$compra->numero} guardada en borrador. Recíbela cuando llegue la mercadería.");
    }

    public function show(Compra $compra): Response
    {
        $compra->load(['proveedor:id,nombre', 'administrador:id,nombre', 'items.producto.portada']);

        return Inertia::render('Admin/Compras/Show', ['compra' => $this->detalle($compra)]);
    }

    public function edit(Compra $compra): Response|RedirectResponse
    {
        if ($compra->estado !== EstadoCompra::Borrador) {
            return redirect()->route('admin.compras.show', $compra);
        }

        return $this->formulario($compra->load(['proveedor:id,nombre', 'administrador:id,nombre', 'items.producto.portada']));
    }

    public function update(CompraRequest $request, Compra $compra, GuardarCompra $guardar): RedirectResponse
    {
        $guardar->ejecutar($request->safe()->except('items'), $request->validated('items'), $request->user('admin'), $compra);

        return redirect()->route('admin.compras.show', $compra)->with('success', 'Cambios guardados.');
    }

    public function recibir(Request $request, Compra $compra, RecibirCompra $recibir): RedirectResponse
    {
        $recibir->ejecutar($compra, $request->user('admin'));

        return back()->with('success', "Compra {$compra->numero} recibida: el stock ya está actualizado.");
    }

    #[Middleware('permiso:compras.anular')]
    public function anular(Request $request, Compra $compra, AnularCompra $anular): RedirectResponse
    {
        $anular->ejecutar($compra, $request->user('admin'));

        return back()->with('success', "Compra {$compra->numero} anulada.");
    }

    /** Buscador de productos del formulario. */
    public function productos(Request $request, ProductoAdminQuery $consulta): JsonResponse
    {
        return response()->json($consulta->paraSelector($request->string('buscar')->toString(), conCosto: true));
    }

    private function formulario(?Compra $compra = null): Response
    {
        return Inertia::render('Admin/Compras/Form', [
            'compra' => $compra === null ? null : $this->detalle($compra),
            'proveedores' => Proveedor::query()->where('estado', EstadoRegistro::Activo->value)
                ->when($compra, fn ($q) => $q->orWhere('id', $compra->proveedor_id))
                ->orderBy('nombre')->get(['id', 'nombre'])->map(fn (Proveedor $p) => ['value' => $p->id, 'label' => $p->nombre])->all(),
            'estadosRegistro' => $this->opciones(EstadoRegistro::cases()),
            'hoy' => now()->format('Y-m-d'),
        ]);
    }

    /** @return array<string, mixed> */
    private function cabecera(Compra $compra): array
    {
        return [
            'id' => $compra->id,
            'numero' => $compra->numero,
            'proveedor' => $compra->proveedor->nombre,
            'fecha' => $compra->fecha->format('d/m/Y'),
            'documento' => $compra->numero_documento,
            'estado' => $compra->estado->value,
            'estadoLabel' => $compra->estado->etiqueta(),
            'total' => $compra->total,
        ];
    }

    /** @return array<string, mixed> */
    private function detalle(Compra $compra): array
    {
        return [
            ...$this->cabecera($compra),
            'proveedorId' => $compra->proveedor_id,
            'fechaIso' => $compra->fecha->format('Y-m-d'),
            'nota' => $compra->nota,
            'autor' => $compra->administrador_id === null ? null : $compra->administrador?->nombre,
            'recibidaEn' => $compra->recibida_en?->format('d/m/Y H:i'),
            'anuladaEn' => $compra->anulada_en?->format('d/m/Y H:i'),
            'items' => $compra->items->map(fn (CompraItem $i) => [
                'productoId' => $i->producto_id,
                'nombre' => $i->producto->nombre,
                'codigo' => $i->producto->codigo,
                'imagenUrl' => $i->producto->portada?->url,
                'stock' => $i->producto->stock,
                'cantidad' => $i->cantidad,
                'costo' => $i->costo_unitario,
                'subtotal' => $i->subtotal,
            ])->all(),
        ];
    }
}
