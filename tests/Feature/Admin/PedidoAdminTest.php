<?php

namespace Tests\Feature\Admin;

use App\Domain\Catalogo\Models\Producto;
use App\Domain\Pedido\Enums\EstadoPago;
use App\Domain\Pedido\Enums\EstadoPedido;
use App\Domain\Pedido\Models\Pago;
use App\Domain\Pedido\Models\Pedido;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PedidoAdminTest extends TestCase
{
    use RefreshDatabase;

    /** Pedido pendiente hecho desde la tienda. */
    private function pedidoWeb(Producto $producto, int $cantidad = 2): Pedido
    {
        $this->withCookie('mp_carrito', json_encode([$producto->id => $cantidad]))->post(route('storefront.pedido.crear'), [
            'nombre' => 'Ana Quispe', 'telefono' => '71234567', 'metodo_entrega' => 'coordinada', 'ciudad_entrega' => 'el_alto',
        ])->assertSessionHasNoErrors();

        return Pedido::query()->latest('id')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function venta(Producto $producto, array $cambios = []): array
    {
        return ['canal' => 'mostrador', 'items' => [['producto_id' => $producto->id, 'cantidad' => 2]], 'pago' => ['metodo' => 'efectivo', 'monto' => '200'], ...$cambios];
    }

    public function test_confirmar_descuenta_el_stock_una_sola_vez_y_fija_el_costo(): void
    {
        $producto = Producto::factory()->create();
        $pedido = $this->pedidoWeb($producto);
        $this->assertSame(10, $producto->fresh()->stock, 'Un pedido pendiente no aparta stock.');

        $this->post(route('admin.pedidos.confirmar', $pedido))->assertSessionHas('success');
        $this->post(route('admin.pedidos.confirmar', $pedido))->assertSessionHas('error');

        $pedido->refresh();
        $this->assertSame(8, $producto->fresh()->stock);
        $this->assertSame('120.00', $pedido->costo_total);
        $this->assertSame('80.00', $pedido->ganancia());
        $this->assertNotNull($pedido->vendido_en);
    }

    public function test_no_confirma_sin_stock_y_no_deja_nada_a_medias(): void
    {
        $producto = Producto::factory()->create();
        $pedido = $this->pedidoWeb($producto, 5);
        $producto->forceFill(['stock' => 3])->save();

        $this->post(route('admin.pedidos.confirmar', $pedido))->assertSessionHas('error');

        $this->assertSame(EstadoPedido::Pendiente, $pedido->fresh()->estado);
        $this->assertSame(3, $producto->fresh()->stock);
    }

    public function test_cobra_en_partes_sin_pasar_del_saldo(): void
    {
        $pedido = $this->pedidoWeb(Producto::factory()->create());
        $pagar = fn (string $monto) => $this->post(route('admin.pedidos.pagar', $pedido), ['metodo' => 'qr', 'monto' => $monto]);

        $pagar('50.50')->assertSessionHas('success');
        $this->assertSame(EstadoPago::Parcial, $pedido->fresh()->estado_pago);
        $this->assertSame('149.50', $pedido->fresh()->saldo());

        $pagar('149.51')->assertSessionHas('error');
        $pagar('149.50')->assertSessionHas('success');
        $this->assertSame(EstadoPago::Pagado, $pedido->fresh()->estado_pago);

        $this->delete(route('admin.pedidos.anular-pago', [$pedido, Pago::query()->oldest('id')->first()]))->assertSessionHas('success');
        $this->assertSame('50.50', $pedido->fresh()->saldo());
    }

    public function test_el_recorrido_no_retrocede_y_cancelar_devuelve_el_stock(): void
    {
        $producto = Producto::factory()->create();
        $pedido = $this->pedidoWeb($producto);
        $avanzar = fn (string $estado) => $this->put(route('admin.pedidos.avanzar', $pedido), ['estado' => $estado, 'transportadora' => 'Trans Copacabana']);

        $avanzar('ENTREGADO')->assertSessionHas('error'); // sin confirmar no se entrega
        $this->post(route('admin.pedidos.confirmar', $pedido));
        $avanzar('EN_CAMINO')->assertSessionHas('success');
        $avanzar('PREPARANDO')->assertSessionHas('error');
        $this->assertSame('Trans Copacabana', $pedido->fresh()->transportadora);

        $this->post(route('admin.pedidos.pagar', $pedido), ['metodo' => 'qr', 'monto' => '10']);
        $this->post(route('admin.pedidos.cancelar', $pedido), ['motivo' => 'Se arrepintió'])->assertSessionHas('error'); // hay dinero cobrado
        $this->delete(route('admin.pedidos.anular-pago', [$pedido, Pago::query()->sole()]));
        $this->post(route('admin.pedidos.cancelar', $pedido), ['motivo' => 'Se arrepintió'])->assertSessionHas('success');

        $this->assertSame(10, $producto->fresh()->stock);
        $this->assertSame(EstadoPedido::Cancelado, $pedido->fresh()->estado);
        $this->get(route('admin.ventas.index'))->assertInertia(fn (Assert $p) => $p->where('resumen.cantidad', 0)->has('ventas', 0));
    }

    public function test_editar_un_pendiente_conserva_el_precio_acordado_y_suma_la_entrega(): void
    {
        $producto = Producto::factory()->create();
        $otro = Producto::factory()->create(['precio' => '30']);
        $pedido = $this->pedidoWeb($producto);
        $producto->update(['precio' => '500']);

        $this->put(route('admin.pedidos.update', $pedido), [
            'nombre' => 'Ana Quispe', 'telefono' => '+591 71234567', 'metodo_entrega' => 'coordinada', 'ciudad' => 'La Paz',
            'costo_envio' => '15', 'descuento' => '5',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1], ['producto_id' => $otro->id, 'cantidad' => 1]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('140.00', $pedido->fresh()->total); // 100 + 30 - 5 + 15
        $this->assertSame('web', $pedido->fresh()->canal->value);
    }

    public function test_la_venta_de_mostrador_sale_entregada_y_pagada(): void
    {
        $producto = Producto::factory()->create();

        $this->post(route('admin.ventas.store'), $this->venta($producto))->assertSessionHasNoErrors();

        $venta = Pedido::query()->sole();
        $this->assertSame([EstadoPedido::Entregado, EstadoPago::Pagado], [$venta->estado, $venta->estado_pago]);
        $this->assertNull($venta->cliente_id);
        $this->assertSame(8, $producto->fresh()->stock);
        $this->get(route('admin.ventas.index'))->assertInertia(fn (Assert $p) => $p
            ->where('resumen.total', 'Bs 200,00')->where('resumen.ganancia', 'Bs 80,00')->where('cobros.0.monto', 'Bs 200,00'));
        $this->get(route('admin.pedidos.show', $venta))->assertInertia(fn (Assert $p) => $p->has('pedido.items', 1)->has('pedido.pagos', 1));
        $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $p) => $p->where('ventas.cantidadHoy', 1)->has('ventas.porDia', 14)->has('ventas.masVendidos', 1));
    }

    public function test_dejar_saldo_en_mostrador_exige_cliente_y_un_error_no_deja_rastro(): void
    {
        $producto = Producto::factory()->create();

        $this->post(route('admin.ventas.store'), $this->venta($producto, ['pago' => null]))->assertSessionHas('error');
        $this->assertDatabaseCount('pedido', 0);
        $this->assertSame(10, $producto->fresh()->stock);

        $this->post(route('admin.ventas.store'), $this->venta($producto, ['pago' => null, 'nombre' => 'Luis', 'telefono' => '60000001']))->assertSessionHas('success');
        $this->get(route('admin.clientes.index'))->assertInertia(fn (Assert $p) => $p->where('clientes.0.compras', 1)->where('clientes.0.nombre', 'Luis'));
    }

    public function test_cada_rol_llega_hasta_donde_le_toca(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $producto = Producto::factory()->create();
        $pedido = $this->pedidoWeb($producto);

        $this->actingAsAdmin('Vendedor');
        $this->get(route('admin.pedidos.show', $pedido))->assertInertia(fn (Assert $p) => $p->missing('pedido.ganancia')->etc());
        $this->post(route('admin.pedidos.confirmar', $pedido))->assertSessionHas('success');
        $this->post(route('admin.pedidos.cancelar', $pedido), ['motivo' => 'x'])->assertForbidden();
        $this->post(route('admin.ventas.store'), $this->venta($producto, ['descuento' => '10']))->assertForbidden();
        $this->get(route('admin.ventas.index'))->assertInertia(fn (Assert $p) => $p->where('resumen.ganancia', null));
        $this->get(route('admin.configuracion.edit'))->assertForbidden();
        $this->assertArrayNotHasKey('costo', $this->getJson(route('admin.ventas.productos', ['buscar' => $producto->nombre]))->assertOk()->json(0));

        $this->actingAsAdmin('Editor de catálogo');
        $this->get(route('admin.pedidos.index'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $p) => $p->where('ventas', null)->where('pedidos', null));
    }

    public function test_la_configuracion_guarda_los_datos_de_la_tienda(): void
    {
        $this->put(route('admin.configuracion.update'), ['nombre_comercial' => 'Juguetelandia', 'whatsapp' => '+591 700-00001', 'facebook' => 'https://facebook.com/x'])->assertSessionHasNoErrors();

        $this->get(route('admin.configuracion.edit'))->assertInertia(fn (Assert $p) => $p
            ->where('empresa.nombre_comercial', 'Juguetelandia')->where('empresa.whatsapp', '70000001')->where('empresa.facebook', 'https://facebook.com/x'));
    }
}
