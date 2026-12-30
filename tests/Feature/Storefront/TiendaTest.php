<?php

namespace Tests\Feature\Storefront;

use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Marca;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Pedido\Models\Cliente;
use App\Domain\Pedido\Models\Pedido;
use App\Domain\Tienda\Models\Empresa;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<int, int>  $cantidades */
    private function conCarrito(array $cantidades): static
    {
        return $this->withCookie('mp_carrito', (string) json_encode($cantidades));
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return ['nombre' => 'Ana Quispe', 'telefono' => '712-34567', 'metodo_entrega' => 'coordinada', 'ciudad_entrega' => 'la_paz', ...$cambios];
    }

    public function test_el_catalogo_solo_muestra_lo_publicado_en_categorias_activas(): void
    {
        $visible = Producto::factory()->create();
        $borrador = Producto::factory()->borrador()->create();
        $inactiva = Categoria::factory()->inactiva()->create();
        $oculto = Producto::factory()->create(['categoria_id' => Categoria::factory()->hijaDe($inactiva)]);

        $this->get(route('storefront.catalogo'))->assertInertia(fn (Assert $p) => $p->has('productos', 1)->where('productos.0.id', $visible->id)
            ->missing('productos.0.costo')->missing('productos.0.stock'));
        $this->get(route('storefront.producto', $visible->slug))->assertOk();
        $this->get(route('storefront.producto', $borrador->slug))->assertNotFound();
        $this->get(route('storefront.producto', $oculto->slug))->assertNotFound();
        $this->get(route('storefront.categoria', $inactiva->slug))->assertNotFound();
        $this->get(route('storefront.sitemap'))->assertOk()->assertSee($visible->slug)->assertDontSee($oculto->slug);
        $this->get(route('storefront.robots'))->assertOk()->assertSee('Disallow: /admin');
    }

    public function test_filtra_por_rama_marca_edad_precio_y_texto(): void
    {
        $padre = Categoria::factory()->create();
        $marca = Marca::factory()->create();
        $buscado = Producto::factory()->create([
            'nombre' => 'Pista de autos', 'categoria_id' => Categoria::factory()->hijaDe($padre), 'marca_id' => $marca->id,
            'precio' => '200', 'precio_oferta' => '80', 'edad_desde' => 3, 'edad_hasta' => 6,
        ]);
        Producto::factory()->create(['nombre' => 'Muñeca']);

        foreach ([['marca' => $marca->slug], ['edad' => 5], ['precio_max' => 90], ['oferta' => 1], ['buscar' => 'autos pista']] as $filtro) {
            $this->get(route('storefront.catalogo', $filtro))->assertInertia(fn (Assert $p) => $p->has('productos', 1)->where('productos.0.id', $buscado->id));
        }

        $this->get(route('storefront.catalogo', ['edad' => 9]))->assertInertia(fn (Assert $p) => $p->has('productos', 0));
        $this->get(route('storefront.categoria', $padre->slug))->assertInertia(fn (Assert $p) => $p->has('productos', 1)->where('productos.0.precio', 'Bs 80,00')->where('productos.0.descuento', 60));
    }

    public function test_el_carrito_no_pasa_del_stock_y_avisa_los_cambios(): void
    {
        $producto = Producto::factory()->create(['stock' => 3]);
        $agotado = Producto::factory()->agotado()->create();

        $respuesta = $this->post(route('storefront.carrito.agregar'), ['producto_id' => $producto->id, 'cantidad' => 9])->assertSessionHas('success');
        $this->assertSame([$producto->id => 3], json_decode($respuesta->getCookie('mp_carrito')->getValue(), true));
        $this->post(route('storefront.carrito.agregar'), ['producto_id' => $agotado->id, 'cantidad' => 1])->assertSessionHas('error');

        $this->conCarrito([$producto->id => 5, $agotado->id => 1])->get(route('storefront.carrito'))
            ->assertInertia(fn (Assert $p) => $p->has('lineas', 1)->where('lineas.0.cantidad', 3)->where('total', 'Bs 300,00')->has('avisos', 2)->where('carrito.unidades', 3));
    }

    public function test_pide_y_continua_por_whatsapp(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $vendedor = $this->actingAsAdmin('Vendedor');
        $almacen = $this->actingAsAdmin('Encargado de almacén');
        Empresa::actual()->update(['whatsapp' => '70000001']);
        $producto = Producto::factory()->create(['nombre' => 'Bloques', 'precio_oferta' => '90']);

        $respuesta = $this->conCarrito([$producto->id => 2])->post(route('storefront.pedido.crear'), $this->datos());

        $pedido = Pedido::query()->with('items')->sole();
        $respuesta->assertRedirect(route('storefront.pedido', $pedido->token));
        $this->assertSame(['180.00', 'La Paz', '71234567'], [$pedido->total, $pedido->ciudad, $pedido->telefono_cliente]);
        $this->assertSame('{}', $respuesta->getCookie('mp_carrito')->getValue());
        $this->assertSame([1, 0], [$vendedor->notifications()->count(), $almacen->notifications()->count()]);

        $this->get(route('storefront.pedido', $pedido->token))->assertInertia(fn (Assert $p) => $p
            ->where('pedido.numero', $pedido->numero)
            ->where('whatsappUrl', fn (string $url) => str_starts_with($url, 'https://wa.me/59170000001?text=') && str_contains(rawurldecode($url), 'Bloques')));
    }

    public function test_el_envio_por_pagar_pide_destino_y_no_suma_flete(): void
    {
        $producto = Producto::factory()->create();
        $envio = ['metodo_entrega' => 'envio_por_pagar', 'ciudad_entrega' => null];

        $this->conCarrito([$producto->id => 1])->post(route('storefront.pedido.crear'), $this->datos($envio))->assertSessionHasErrors(['departamento', 'ciudad']);
        $this->conCarrito([$producto->id => 1])->post(route('storefront.pedido.crear'), $this->datos([...$envio, 'departamento' => 'tarija', 'ciudad' => 'Yacuiba']))->assertSessionHasNoErrors();

        $this->assertSame(['100.00', 'Yacuiba'], [Pedido::query()->sole()->total, Pedido::query()->sole()->ciudad]);
    }

    public function test_no_pide_con_el_carrito_vacio_o_cambiado(): void
    {
        $producto = Producto::factory()->create(['stock' => 1]);

        $this->post(route('storefront.pedido.crear'), $this->datos())->assertRedirect(route('storefront.carrito'));
        $this->conCarrito([$producto->id => 3])->post(route('storefront.pedido.crear'), $this->datos())->assertRedirect(route('storefront.carrito'));
        $this->assertDatabaseCount('pedido', 0);
    }

    public function test_escribir_el_celular_de_otro_no_cambia_sus_datos(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Rosa', 'telefono' => '71234567', 'direccion' => 'Sopocachi']);

        $this->conCarrito([Producto::factory()->create()->id => 1])->post(route('storefront.pedido.crear'), $this->datos(['nombre' => 'Otro', 'direccion' => 'Falsa 123']));

        $this->assertSame(['Rosa', 'Sopocachi'], [$cliente->fresh()->nombre, $cliente->fresh()->direccion]);
        $this->assertSame($cliente->id, Pedido::query()->sole()->cliente_id);
    }

    public function test_limita_los_pedidos_repetidos_del_mismo_celular(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post(route('storefront.pedido.crear'), $this->datos());
        }

        $this->post(route('storefront.pedido.crear'), $this->datos())->assertSessionHas('error', fn (string $aviso) => str_contains($aviso, 'demasiados intentos'));
    }
}
