<?php

namespace App\Domain\Pedido\Actions;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Pedido\Enums\CanalVenta;
use App\Domain\Pedido\Enums\CiudadEntrega;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Enums\MetodoEntrega;
use App\Domain\Pedido\Models\Pedido;
use App\Domain\Pedido\Notifications\PedidoRecibido;
use App\Domain\Pedido\Services\LineasDePedido;
use App\Domain\Pedido\Services\ResolverCliente;
use App\Domain\Tienda\Services\Numerador;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Pedido hecho en la tienda en línea. Queda PENDIENTE y no aparta stock: el pago y la entrega se cierran por
 * WhatsApp y el stock sale cuando alguien del panel lo confirma (D-008).
 */
class CrearPedidoWeb
{
    public function __construct(
        private readonly Numerador $numerador,
        private readonly ResolverCliente $clientes,
        private readonly LineasDePedido $lineas,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, int>  $cantidades  producto_id => cantidad, ya comprobadas contra el catálogo visible
     */
    public function ejecutar(array $datos, array $cantidades): Pedido
    {
        if ($cantidades === []) {
            throw new ReglaDeNegocioException('Tu carrito está vacío.');
        }

        $metodo = MetodoEntrega::from($datos['metodo_entrega']);
        $ciudad = $metodo === MetodoEntrega::Coordinada
            ? CiudadEntrega::from($datos['ciudad_entrega'])->etiqueta()
            : $datos['ciudad'];

        $pedido = DB::transaction(function () use ($datos, $cantidades, $metodo, $ciudad): Pedido {
            $cliente = $this->clientes->ejecutar(['nombre' => $datos['nombre'], 'telefono' => $datos['telefono'], 'ciudad' => $ciudad, 'direccion' => $datos['direccion'] ?? null]);

            $pedido = new Pedido([
                'numero' => $this->numerador->siguiente(Numerador::PEDIDO),
                'token' => (string) Str::uuid(),
                'cliente_id' => $cliente?->id,
                'canal' => CanalVenta::Web,
                'estado' => EstadoPedido::Pendiente,
                'metodo_entrega' => $metodo,
                'nombre_cliente' => $datos['nombre'],
                'telefono_cliente' => $datos['telefono'],
                'ciudad' => $ciudad,
                'departamento' => $metodo === MetodoEntrega::Coordinada ? 'la_paz' : $datos['departamento'],
                'direccion' => $datos['direccion'] ?? null,
                'nota_cliente' => $datos['nota'] ?? null,
                'descuento' => '0.00',
                'costo_envio' => '0.00',
            ]);

            $this->lineas->escribir($pedido, $cantidades);

            return $pedido;
        });

        $this->avisarAlPanel($pedido);

        return $pedido;
    }

    /** Campanita de quienes pueden ver pedidos. */
    private function avisarAlPanel(Pedido $pedido): void
    {
        Notification::send(
            Administrador::query()->where('estado', EstadoCuenta::Activo->value)
                ->whereHas('roles.permissions', fn ($q) => $q->where('name', 'pedidos.ver'))
                ->get(),
            new PedidoRecibido($pedido),
        );
    }
}
