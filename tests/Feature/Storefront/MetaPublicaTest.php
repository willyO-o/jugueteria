<?php

namespace Tests\Feature\Storefront;

use App\Domain\Catalogo\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lo que leen WhatsApp, Facebook y los buscadores: el HTML inicial, sin JavaScript. */
class MetaPublicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ficha_lleva_foto_precio_y_nombre_en_el_html_inicial(): void
    {
        $producto = Producto::factory()->create(['nombre' => 'Oso "Grande" & suave', 'descripcion' => 'Muy abrazable.', 'precio' => '95.00']);
        $producto->imagenes()->create(['imagen' => 'productos/oso.webp', 'orden' => 0]);

        $this->get(route('storefront.producto', $producto->slug))->assertOk()
            ->assertSee('property="og:title" content="Oso &quot;Grande&quot; &amp; suave | ', false)
            ->assertSee('property="og:description" content="Bs 95,00. Muy abrazable."', false)
            ->assertSee('property="og:image" content="'.url('/storage/productos/oso.webp').'"', false)
            ->assertSee('content="index, follow"', false);
    }

    public function test_solo_se_indexa_lo_que_conviene(): void
    {
        foreach ([route('storefront.catalogo') => true, route('storefront.catalogo', ['edad' => 0]) => false, route('storefront.catalogo', ['orden' => 'nombre']) => false, route('storefront.carrito') => false, route('login') => false, route('admin.login') => false] as $url => $seIndexa) {
            $this->get($url)->assertOk()->assertSee($seIndexa ? 'content="index, follow"' : 'content="noindex, nofollow"', false);
        }
    }
}
