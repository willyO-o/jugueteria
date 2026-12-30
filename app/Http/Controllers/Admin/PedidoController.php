<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Pedido\Actions\AvanzarPedido;
use App\Domain\Pedido\Actions\CancelarPedido;
use App\Domain\Pedido\Actions\ConfirmarPedido;
use App\Domain\Pedido\Actions\GuardarPedidoInterno;
use App\Domain\Pedido\Actions\RegistrarPago;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Enums\MetodoPago;
use App\Domain\Pedido\Models\Pago;
use App\Domain\Pedido\Models\Pedido;
use App\Domain\Pedido\Queries\PedidoQuery;
use App\Domain\Tienda\Enums\Departamento;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PedidoInternoRequest;
use App\Http\Resources\Admin\PedidoResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Atención de pedidos: confirmar, cobrar, preparar, entregar y cancelar. */
#[Middleware('permiso:pedidos')]
class PedidoController extends Controller
{
    use PaginaParaInertia;

    public function index(Request $request, PedidoQuery $consulta): Response
    {
        $filtros = [];

        foreach (['buscar', 'estado', 'pago', 'canal', 'desde', 'hasta'] as $clave) {
            $filtros[$clave] = $request->string($clave)->toString() ?: null;
        }

        $pedidos = $consulta->pedidos($filtros)->paginate(PedidoQuery::POR_PAGINA)->withQueryString();

        return Inertia::render('Admin/Pedidos/Index', [
            'pedidos' => PedidoResource::collection($pedidos->items())->resolve(),
            'meta' => $this->meta($pedidos),
            'filtros' => $filtros,
            'porEstado' => $consulta->porEstado(),
            'estados' => $this->opciones(EstadoPedido::cases()),
            'estadosPago' => $this->opciones(EstadoPago::cases()),
        ]);
    }

    public function show(Pedido $pedido): Response
    {
        $pedido->load(['items.producto.portada', 'pagos.administrador:id,nombre', 'administrador:id,nombre']);

        return Inertia::render('Admin/Pedidos/Show', [
            'pedido' => PedidoResource::make($pedido)->resolve(),
            'metodosPago' => $this->opciones(MetodoPago::cases()),
        ]);
    }

    public function edit(Pedido $pedido): Response|RedirectResponse
    {
        if ($pedido->estado !== EstadoPedido::Pendiente) {
            return redirect()->route('admin.pedidos.show', $pedido)->with('error', 'Sólo se puede editar un pedido pendiente.');
        }

        return Inertia::render('Admin/Ventas/Form', [
            'pedido' => PedidoResource::make($pedido->load('items.producto.portada'))->resolve(),
            'departamentos' => $this->opciones(Departamento::cases()),
            'metodosPago' => $this->opciones(MetodoPago::cases()),
        ]);
    }

    public function update(PedidoInternoRequest $request, Pedido $pedido, GuardarPedidoInterno $guardar): RedirectResponse
    {
        $datos = $request->datosPedido();

        // Sin permiso de descuento se conserva el que ya tenía.
        if (! $request->user('admin')->can('ventas.descuento')) {
            $datos['descuento'] = (string) $pedido->descuento;
        }

        $guardar->editar($pedido, $datos, $request->cantidades());

        return redirect()->route('admin.pedidos.show', $pedido)->with('success', 'Pedido actualizado.');
    }

    public function confirmar(Request $request, Pedido $pedido, ConfirmarPedido $confirmar): RedirectResponse
    {
        $confirmar->ejecutar($pedido, $request->user('admin'));

        return back()->with('success', "Pedido {$pedido->numero} confirmado: el stock ya fue descontado.");
    }

    public function avanzar(Request $request, Pedido $pedido, AvanzarPedido $avanzar): RedirectResponse
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::enum(EstadoPedido::class)],
            'transportadora' => ['nullable', 'string', 'max:100'],
            'numero_guia' => ['nullable', 'string', 'max:60'],
        ]);
        $destino = EstadoPedido::from($datos['estado']);

        $avanzar->ejecutar($pedido, $destino, ['transportadora' => $datos['transportadora'] ?? null, 'numero_guia' => $datos['numero_guia'] ?? null]);

        return back()->with('success', "Pedido {$pedido->numero}: {$destino->etiqueta()}.");
    }

    #[Middleware('permiso:pedidos.cancelar')]
    public function cancelar(Request $request, Pedido $pedido, CancelarPedido $cancelar): RedirectResponse
    {
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:255']]);
        $cancelar->ejecutar($pedido, $datos['motivo'], $request->user('admin'));

        return back()->with('success', "Pedido {$pedido->numero} cancelado.");
    }

    #[Middleware('permiso:pedidos.cobrar')]
    public function pagar(Request $request, Pedido $pedido, RegistrarPago $registrar): RedirectResponse
    {
        $datos = $request->validate([
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'monto' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'referencia' => ['nullable', 'string', 'max:100'],
        ]);
        $registrar->ejecutar($pedido, MetodoPago::from($datos['metodo']), (string) $datos['monto'], $datos['referencia'] ?? null, $request->user('admin'));

        return back()->with('success', 'Pago registrado.');
    }

    #[Middleware('permiso:pedidos.cancelar')]
    public function anularPago(Pedido $pedido, Pago $pago, RegistrarPago $registrar): RedirectResponse
    {
        abort_unless($pago->pedido_id === $pedido->id, 404);
        $registrar->anular($pago);

        return back()->with('success', 'Pago anulado.');
    }
}
