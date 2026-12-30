<?php

namespace App\Domain\Pedido\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Pedido\Enums\CanalVenta;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Enums\MetodoEntrega;
use App\Domain\Pedido\Enums\MetodoPago;
use App\Domain\Pedido\Models\Pedido;
use App\Domain\Pedido\Services\LineasDePedido;
use App\Domain\Pedido\Services\ResolverCliente;
use App\Domain\Tienda\Services\Numerador;
use App\Support\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registra desde el panel una venta de mostrador (se entrega y se cobra en el acto) o un pedido tomado por
 * WhatsApp (queda confirmado), y edita un pedido que todavía está pendiente.
 */
class GuardarPedidoInterno
{
    public function __construct(
        private readonly Numerador $numerador,
        private readonly ResolverCliente $clientes,
        private readonly LineasDePedido $lineas,
        private readonly ConfirmarPedido $confirmar,
        private readonly RegistrarPago $pagos,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, int>  $cantidades  producto_id => cantidad
     * @param  array{metodo: string, monto: string, referencia?: string|null}|null  $pago
     */
    public function crear(array $datos, array $cantidades, ?array $pago, Administrador $actor): Pedido
    {
        return DB::transaction(function () use ($datos, $cantidades, $pago, $actor): Pedido {
            $canal = CanalVenta::from($datos['canal']);
            $enMostrador = $canal === CanalVenta::Mostrador;

            $pedido = new Pedido([
                ...$this->atributos($datos, $enMostrador ? MetodoEntrega::EnTienda : MetodoEntrega::from($datos['metodo_entrega'])),
                'numero' => $this->numerador->siguiente(Numerador::PEDIDO),
                'token' => (string) Str::uuid(),
                'administrador_id' => $actor->id,
                'canal' => $canal,
                'estado' => EstadoPedido::Pendiente,
            ]);

            $this->lineas->escribir($pedido, $cantidades);
            $pedido = $this->confirmar->ejecutar($pedido, $actor);

            if ($pago !== null) {
                $this->pagos->ejecutar($pedido, MetodoPago::from($pago['metodo']), $pago['monto'], $pago['referencia'] ?? null, $actor);
            }

            $pedido->refresh();

            if ($enMostrador) {
                if (bccomp($pedido->saldo(), '0', 2) > 0 && $pedido->cliente_id === null) {
                    throw new ReglaDeNegocioException('Para dejar un saldo pendiente registra el nombre y el celular del cliente.');
                }

                $pedido->update(['estado' => EstadoPedido::Entregado, 'entregado_en' => now()]);
            }

            return $pedido;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, int>  $cantidades
     */
    public function editar(Pedido $pedido, array $datos, array $cantidades): Pedido
    {
        return DB::transaction(function () use ($pedido, $datos, $cantidades): Pedido {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== EstadoPedido::Pendiente) {
                throw new ReglaDeNegocioException("El pedido {$pedido->numero} ya no está pendiente: sus productos no se pueden cambiar.");
            }

            $pedido->fill($this->atributos($datos, MetodoEntrega::from($datos['metodo_entrega'])));
            $this->lineas->escribir($pedido, $cantidades);

            return $pedido;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function atributos(array $datos, MetodoEntrega $metodo): array
    {
        $enTienda = $metodo === MetodoEntrega::EnTienda;

        return [
            'metodo_entrega' => $metodo,
            'cliente_id' => $this->clientes->ejecutar($datos)?->id,
            'nombre_cliente' => $datos['nombre'] ?? null,
            'telefono_cliente' => $datos['telefono'] ?? null,
            'ciudad' => $enTienda ? null : ($datos['ciudad'] ?? null),
            'departamento' => $enTienda ? null : ($datos['departamento'] ?? null),
            'direccion' => $enTienda ? null : ($datos['direccion'] ?? null),
            'descuento' => $datos['descuento'] ?? '0.00',
            // En el envío por pagar el flete lo paga el cliente a la transportadora: nunca suma al total.
            'costo_envio' => $metodo === MetodoEntrega::Coordinada ? ($datos['costo_envio'] ?? '0.00') : '0.00',
            'nota_interna' => $datos['nota_interna'] ?? null,
        ];
    }
}
