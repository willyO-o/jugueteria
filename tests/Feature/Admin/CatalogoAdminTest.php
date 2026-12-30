<?php

namespace Tests\Feature\Admin;

use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Marca;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Inventario\Models\MovimientoInventario;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogoAdminTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function datosProducto(array $cambios = []): array
    {
        return [
            'nombre' => 'Pista de autos', 'categoria_id' => Categoria::factory()->create()->id, 'precio' => '150.50',
            'stock_minimo' => 1, 'destacado' => false, 'estado' => 'PUBLICADO', ...$cambios,
        ];
    }

    public function test_crea_una_subcategoria_con_su_ruta_y_nivel(): void
    {
        $padre = Categoria::factory()->create();

        $this->post(route('admin.categorias.store'), ['nombre' => 'Sonajeros', 'categoria_padre_id' => $padre->id, 'estado' => 'ACTIVO'])
            ->assertSessionHas('creada');

        $hija = Categoria::query()->where('nombre', 'Sonajeros')->sole();
        $this->assertSame(1, $hija->nivel);
        $this->assertSame("/{$padre->id}/{$hija->id}/", $hija->ruta);
    }

    public function test_mover_una_rama_actualiza_a_sus_descendientes_y_no_admite_ciclos(): void
    {
        $a = Categoria::factory()->create();
        $b = Categoria::factory()->create();
        $hija = Categoria::factory()->hijaDe($b)->create();

        $this->put(route('admin.categorias.update', $b), ['nombre' => $b->nombre, 'categoria_padre_id' => $a->id, 'estado' => 'ACTIVO'])->assertSessionHas('success');
        $this->assertSame("/{$a->id}/{$b->id}/{$hija->id}/", $hija->fresh()->ruta);
        $this->assertSame(2, $hija->fresh()->nivel);

        $this->put(route('admin.categorias.update', $a), ['nombre' => $a->nombre, 'categoria_padre_id' => $hija->id, 'estado' => 'ACTIVO'])->assertSessionHas('error');
        $this->assertNull($a->fresh()->categoria_padre_id);
    }

    public function test_no_elimina_categorias_ni_marcas_en_uso(): void
    {
        $producto = Producto::factory()->create(['marca_id' => Marca::factory()]);

        $this->delete(route('admin.categorias.destroy', $producto->categoria_id))->assertSessionHas('error');
        $this->delete(route('admin.marcas.destroy', $producto->marca_id))->assertSessionHas('error');
        $this->assertModelExists($producto->categoria()->first());
        $this->assertModelExists($producto->marca()->first());
    }

    public function test_crea_un_producto_con_fotos_codigo_automatico_y_stock_inicial(): void
    {
        Storage::fake('public');

        $this->post(route('admin.productos.store'), $this->datosProducto([
            'precio_oferta' => '120', 'costo' => '80', 'stock_inicial' => 7,
            'nuevas' => [UploadedFile::fake()->image('a.jpg', 2400, 1200), UploadedFile::fake()->image('b.png', 100, 100)],
            'galeria' => ['nueva:1', 'nueva:0'],
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $producto = Producto::query()->with('imagenes')->sole();
        $this->assertSame('120.00', $producto->precio_venta);
        $this->assertSame('80.00', $producto->costo);
        $this->assertSame(7, $producto->stock);
        $this->assertNotEmpty($producto->codigo);
        $this->assertNotNull($producto->publicado_en);
        $this->assertCount(2, $producto->imagenes);
        // La segunda foto se eligió como portada; la grande quedó reducida.
        [$anchoPortada] = getimagesizefromstring(Storage::disk('public')->get($producto->imagenes[0]->imagen));
        [$anchoSegunda] = getimagesizefromstring(Storage::disk('public')->get($producto->imagenes[1]->imagen));
        $this->assertSame([100, 1600], [$anchoPortada, $anchoSegunda]);
        $this->assertDatabaseHas('movimiento_inventario', ['producto_id' => $producto->id, 'tipo' => 'stock_inicial', 'cantidad' => 7]);
    }

    public function test_editar_quita_fotos_y_no_toca_el_stock_ni_el_enlace_publicado(): void
    {
        Storage::fake('public');
        $producto = Producto::factory()->create();
        $foto = UploadedFile::fake()->image('a.jpg')->store('productos', 'public');
        $imagen = $producto->imagenes()->create(['imagen' => $foto, 'orden' => 0]);
        $ajena = Producto::factory()->create()->imagenes()->create(['imagen' => 'productos/otra.webp', 'orden' => 0]);

        $this->put(route('admin.productos.update', $producto), $this->datosProducto(['nombre' => 'Otro nombre', 'stock_inicial' => 99, 'galeria' => [(string) $ajena->id]]))->assertSessionHasNoErrors();

        $this->assertModelMissing($imagen);
        $this->assertModelExists($ajena);
        Storage::disk('public')->assertMissing($foto);
        $this->assertSame(10, $producto->fresh()->stock);
        $this->assertSame($producto->slug, $producto->fresh()->slug);
    }

    public function test_la_oferta_debe_ser_menor_que_el_precio(): void
    {
        $this->post(route('admin.productos.store'), $this->datosProducto(['precio_oferta' => '200']))->assertSessionHasErrors('precio_oferta');
    }

    public function test_sin_permiso_de_costos_ni_se_ve_ni_se_cambia_el_costo(): void
    {
        $this->seed(RolesYPermisosSeeder::class);
        $producto = Producto::factory()->create();
        $this->actingAsAdmin('Editor de catálogo');

        $this->get(route('admin.productos.edit', $producto))->assertInertia(fn (Assert $p) => $p->missing('producto.costo')->etc());
        $this->put(route('admin.productos.update', $producto), $this->datosProducto(['costo' => '1']))->assertSessionHasNoErrors();
        $this->assertSame('60.00', $producto->fresh()->costo);
    }

    public function test_el_filtro_por_categoria_incluye_sus_subcategorias(): void
    {
        $padre = Categoria::factory()->create();
        $enHija = Producto::factory()->create(['categoria_id' => Categoria::factory()->hijaDe($padre)]);
        Producto::factory()->create();

        $this->get(route('admin.productos.index', ['categoria' => $padre->id]))
            ->assertInertia(fn (Assert $p) => $p->has('productos', 1)->where('productos.0.id', $enHija->id));
    }

    public function test_ajustar_el_stock_deja_la_diferencia_en_el_libro(): void
    {
        $producto = Producto::factory()->create();

        $this->post(route('admin.inventario.ajustar', $producto), ['contado' => 6, 'motivo' => 'Conteo'])->assertSessionHas('success');

        $this->assertSame(6, $producto->fresh()->stock);
        $movimiento = MovimientoInventario::query()->sole();
        $this->assertSame([-4, 10, 6], [$movimiento->cantidad, $movimiento->stock_anterior, $movimiento->stock_nuevo]);
        $this->get(route('admin.inventario.movimientos'))->assertInertia(fn (Assert $p) => $p->has('movimientos', 1)->where('movimientos.0.nota', 'Conteo'));
        $this->get(route('admin.inventario.index', ['stock' => 'bajo']))->assertInertia(fn (Assert $p) => $p->has('productos', 0));
    }
}
