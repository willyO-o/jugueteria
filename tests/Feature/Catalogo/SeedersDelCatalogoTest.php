<?php

namespace Tests\Feature\Catalogo;

use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Pedido\Models\Pedido;
use Database\Seeders\CategoriaInicialSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemostracionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersDelCatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_categorias_iniciales_no_vuelven_tras_editarlas(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, Producto::query()->count());
        $hija = Categoria::query()->where('nombre', 'Peluches')->firstOrFail();
        $this->assertSame(1, $hija->nivel);
        $hija->delete();

        $this->seed(CategoriaInicialSeeder::class);

        $this->assertNull(Categoria::query()->where('nombre', 'Peluches')->first());
    }

    public function test_la_demostracion_no_toca_un_catalogo_con_productos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemostracionSeeder::class);
        $this->assertSame([16, 3], [Producto::query()->count(), Pedido::query()->count()]);

        $this->seed(DemostracionSeeder::class);

        $this->assertSame([16, 3], [Producto::query()->count(), Pedido::query()->count()]);
    }
}
