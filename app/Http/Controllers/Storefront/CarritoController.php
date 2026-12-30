<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogo\Queries\ProductoTiendaQuery;
use App\Domain\Pedido\Enums\CiudadEntrega;
use App\Domain\Tienda\Enums\Departamento;
use App\Domain\Tienda\Services\Carrito;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductoTarjetaResource;
use App\Support\Dinero;
use App\Support\MetaPublica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CarritoController extends Controller
{
    use PaginaParaInertia;

    public function __construct(private readonly Carrito $carrito) {}

    public function index(): Response
    {
        $detalle = $this->carrito->detalle();

        return Inertia::render('Storefront/Carrito', [
            'seoMeta' => MetaPublica::para('Tu carrito', noindex: true),
            'lineas' => array_map(fn (array $l) => [
                ...ProductoTarjetaResource::make($l['producto'])->resolve(),
                'cantidad' => $l['cantidad'],
                'maximo' => min($l['producto']->stock, Carrito::MAXIMO_POR_LINEA),
                'subtotal' => Dinero::bob($l['subtotal']),
            ], $detalle['lineas']),
            'total' => Dinero::bob($detalle['total']),
            'avisos' => $detalle['avisos'],
            'ciudades' => $this->opciones(CiudadEntrega::cases()),
            'departamentos' => $this->opciones(Departamento::cases()),
        ]);
    }

    /** Suma unidades a lo que ya había. */
    public function agregar(Request $request, ProductoTiendaQuery $productos): RedirectResponse
    {
        $datos = $request->validate(['producto_id' => ['required', 'integer'], 'cantidad' => ['required', 'integer', 'min:1', 'max:'.Carrito::MAXIMO_POR_LINEA]]);
        $producto = $productos->visibles()->findOrFail($datos['producto_id']);
        $antes = $this->carrito->cantidades()[$producto->id] ?? 0;
        $ahora = $this->carrito->fijar($producto, $antes + (int) $datos['cantidad']);

        return match (true) {
            $ahora === 0 => back()->with('error', $producto->stock <= 0 ? "«{$producto->nombre}» está agotado." : 'Tu carrito está lleno: termina este pedido y haz otro.'),
            $ahora < $antes + (int) $datos['cantidad'] => back()->with('success', "Ya tienes {$ahora} de «{$producto->nombre}», el máximo disponible."),
            default => back()->with('success', "«{$producto->nombre}» está en tu carrito."),
        };
    }

    public function actualizar(Request $request, int $producto, ProductoTiendaQuery $productos): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => ['required', 'integer', 'min:0', 'max:'.Carrito::MAXIMO_POR_LINEA]]);
        $modelo = $productos->visibles()->find($producto);

        if ($modelo === null || (int) $datos['cantidad'] === 0) {
            $this->carrito->quitar($producto);
        } else {
            $this->carrito->fijar($modelo, (int) $datos['cantidad']);
        }

        return back();
    }
}
