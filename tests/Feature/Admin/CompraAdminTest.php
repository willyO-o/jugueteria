<?php

namespace Tests\Feature\Admin;

use App\Domain\Catalogo\Models\Producto;
use App\Domain\Compra\Actions\RecibirCompra;
use App\Domain\Compra\Enums\EstadoCompra;
use App\Domain\Compra\Models\Compra;
use App\Domain\Compra\Models\Proveedor;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CompraAdminTest extends TestCase
{
    use RefreshDatabase;

    private function crearCompra(Producto $producto, int $cantidad = 10, string $costo = '90.00'): Compra
    {
        $this->post(route('admin.compras.store'), [
            'proveedor_id' => Proveedor::factory()->create()->id, 'fecha' => now()->format('Y-m-d'),
            'items' => [['producto_id' => $producto->id, 'cantidad' => $cantidad, 'costo_unitario' => $costo]],
        ])->assertSessionHasNoErrors();

        return Compra::query()->latest('id')->firstOrFail();
    }

    public function test_el_borrador_no_toca_el_stock_y_recibir_lo_suma_con_costo_promedio(): void
    {
        $producto = Producto::factory()->create();
        $compra = $this->crearCompra($producto);

        $this->assertSame('C-00001', $compra->numero);
        $this->assertSame('900.00', $compra->total);
        $this->assertSame(10, $producto->fresh()->stock);

        $this->post(route('admin.compras.recibir', $compra))->assertSessionHas('success');

        $this->assertSame(20, $producto->fresh()->stock);
        $this->assertSame('75.00', $producto->fresh()->costo); // (10×60 + 10×90) / 20
        $this->assertDatabaseHas('movimiento_inventario', ['documento' => 'C-00001', 'tipo' => 'compra', 'cantidad' => 10]);

        // No se recibe dos veces ni se edita después.
        $this->post(route('admin.compras.recibir', $compra))->assertSessionHas('error');
        $this->assertSame(20, $producto->fresh()->stock);
        $this->get(route('admin.compras.edit', $compra))->assertRedirect(route('admin.compras.show', $compra));
    }

    public function test_anular_una_compra_recibida_devuelve_el_stock_y_falla_si_ya_se_vendio(): void
    {
        $producto = Producto::factory()->create(['stock' => 0]);
        $compra = $this->crearCompra($producto);
        $this->post(route('admin.compras.recibir', $compra));

        $producto->refresh()->forceFill(['stock' => 4])->save();
        $this->post(route('admin.compras.anular', $compra))->assertSessionHas('error');
        $this->assertSame(EstadoCompra::Recibida, $compra->fresh()->estado);

        $producto->forceFill(['stock' => 10])->save();
        $this->post(route('admin.compras.anular', $compra))->assertSessionHas('success');
        $this->assertSame(0, $producto->fresh()->stock);
        $this->assertSame(EstadoCompra::Anulada, $compra->fresh()->estado);
    }

    public function test_no_admite_productos_repetidos_ni_compras_vacias(): void
    {
        $producto = Producto::factory()->create();
        $linea = ['producto_id' => $producto->id, 'cantidad' => 1, 'costo_unitario' => '5'];
        $base = ['proveedor_id' => Proveedor::factory()->create()->id, 'fecha' => now()->format('Y-m-d')];

        $this->post(route('admin.compras.store'), [...$base, 'items' => [$linea, $linea]])->assertSessionHasErrors('items.0.producto_id');
        $this->post(route('admin.compras.store'), [...$base, 'items' => []])->assertSessionHasErrors('items');
    }

    public function test_las_pantallas_y_los_permisos(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $compra = $this->crearCompra(Producto::factory()->create());

        $this->actingAsAdmin('Encargado de almacén');
        $this->get(route('admin.compras.index'))->assertInertia(fn (Assert $p) => $p->component('Admin/Compras/Index')->where('compras.0.unidades', 10));
        $this->get(route('admin.compras.show', $compra))->assertInertia(fn (Assert $p) => $p->has('compra.items', 1));
        $this->get(route('admin.compras.edit', $compra))->assertInertia(fn (Assert $p) => $p->component('Admin/Compras/Form'));
        $this->get(route('admin.proveedores.index'))->assertOk();
        $this->post(route('admin.compras.anular', $compra))->assertForbidden();

        $this->actingAsAdmin('Vendedor');
        $this->get(route('admin.compras.index'))->assertForbidden();
    }

    #[DataProvider('costos')]
    public function test_costo_promedio(int $stock, string $costo, int $entrada, string $costoEntrada, string $esperado): void
    {
        $this->assertSame($esperado, RecibirCompra::costoPromedio($stock, $costo, $entrada, $costoEntrada));
    }

    /** @return array<string, array{int, string, int, string, string}> */
    public static function costos(): array
    {
        return [
            'sin stock previo' => [0, '50.00', 5, '80', '80.00'],
            'sin costo conocido' => [5, '0.00', 5, '80.00', '80.00'],
            'redondea hacia arriba' => [1, '10.00', 2, '10.01', '10.01'],
            'redondea hacia abajo' => [2, '10.00', 1, '10.01', '10.00'],
        ];
    }
}
