<?php

namespace Database\Seeders;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Catalogo\Actions\GuardarProducto;
use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Marca;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Compra\Actions\GuardarCompra;
use App\Domain\Compra\Actions\RecibirCompra;
use App\Domain\Compra\Models\Proveedor;
use App\Domain\Pedido\Actions\ConfirmarPedido;
use App\Domain\Pedido\Actions\CrearPedidoWeb;
use App\Domain\Pedido\Actions\RegistrarPago;
use App\Domain\Pedido\Enums\MetodoPago;
use Illuminate\Database\Seeder;

/**
 * Juguetes, marcas y pedidos INVENTADOS para ver la tienda con contenido. No lo llama `DatabaseSeeder`:
 * `php artisan db:seed --class=DemostracionSeeder`. Se niega en producción o si ya hay productos.
 */
class DemostracionSeeder extends Seeder
{
    /** [nombre, categoría, marca, precio, oferta, costo, stock, edad desde, edad hasta, destacado] */
    private const PRODUCTOS = [
        ['Set de bloques castillo, 240 piezas', 'Sets para armar', 'Bloquín', '189.00', '159.00', '95.00', 12, 6, null, true],
        ['Bloques gigantes para primeras torres, 30 piezas', 'Bloques grandes', 'Bloquín', '120.00', null, '62.00', 8, 1, 4, true],
        ['Oso de peluche abrazable, 60 cm', 'Peluches', 'Pachamimos', '95.00', null, '48.00', 15, 0, null, true],
        ['Llama de peluche con chullo', 'Peluches', 'Pachamimos', '65.00', '55.00', '30.00', 20, 0, null, true],
        ['Camión volquete de arena', 'Autos y camiones', 'Rodarín', '78.00', null, '41.00', 9, 3, 8, false],
        ['Auto todoterreno a control remoto', 'Control remoto', 'Rodarín', '245.00', '215.00', '140.00', 4, 8, null, true],
        ['Pista de carreras con doble curva', 'Pistas y trenes', 'Rodarín', '210.00', null, '118.00', 6, 5, 12, false],
        ['Muñeca de trapo con vestido de aguayo', 'Muñecas', 'Pachamimos', '85.00', null, '40.00', 10, 3, null, false],
        ['Casa de muñecas de madera', 'Casas y accesorios', null, '420.00', null, '260.00', 2, 4, null, true],
        ['Rompecabezas del Salar de Uyuni, 500 piezas', 'Rompecabezas', 'Armalindo', '70.00', null, '34.00', 14, 9, null, false],
        ['Juego de memoria con animales de los Andes', 'Cartas y tableros', 'Armalindo', '45.00', null, '19.00', 25, 4, null, false],
        ['Kit de experimentos de volcanes', 'Ciencia y experimentos', 'Curiosa', '135.00', '110.00', '70.00', 7, 8, 14, true],
        ['Maletín de arte, 80 piezas', 'Dibujo y manualidades', 'Curiosa', '98.00', null, '52.00', 11, 5, null, false],
        ['Abecedario magnético de madera', 'Letras y números', 'Curiosa', '60.00', null, '28.00', 0, 3, 7, false],
        ['Sonajero de madera con campanitas', 'Sonajeros y mordedores', null, '35.00', null, '15.00', 18, 0, 1, false],
        ['Patitos para el baño, 6 unidades', 'Juguetes de baño', null, '40.00', null, '17.00', 3, 1, 4, false],
    ];

    public function run(GuardarProducto $guardar, GuardarCompra $comprar, RecibirCompra $recibir, CrearPedidoWeb $pedir, ConfirmarPedido $confirmar, RegistrarPago $cobrar): void
    {
        $actor = Administrador::query()->first();

        if (app()->isProduction() || Producto::query()->exists() || $actor === null) {
            $this->command?->warn('No se cargó la demostración: es producción, ya hay productos o falta correr db:seed.');

            return;
        }

        $this->call(CategoriaInicialSeeder::class);
        $productos = [];

        foreach (self::PRODUCTOS as [$nombre, $categoria, $marca, $precio, $oferta, $costo, $stock, $desde, $hasta, $destacado]) {
            $productos[] = $guardar->ejecutar([
                'nombre' => $nombre,
                'categoria_id' => Categoria::query()->firstOrCreate(['nombre' => $categoria], Categoria::factory()->raw(['nombre' => $categoria]))->id,
                'marca_id' => $marca === null ? null : (Marca::query()->firstWhere('nombre', $marca) ?? Marca::factory()->create(['nombre' => $marca, 'slug' => str($marca)->slug()->toString()]))->id,
                'descripcion' => "Producto de demostración.\n\nAquí va la descripción del juguete: qué incluye, de qué está hecho y cómo se juega.",
                'precio' => $precio, 'precio_oferta' => $oferta, 'stock_minimo' => 3,
                'edad_desde' => $desde, 'edad_hasta' => $hasta, 'destacado' => $destacado,
                'estado' => EstadoProducto::Publicado,
            ], [], [], $actor, null, $costo, $stock);
        }

        $proveedor = Proveedor::factory()->create(['nombre' => 'Importadora de ejemplo']);
        $item = fn (int $i, int $cantidad): array => ['producto_id' => $productos[$i]->id, 'cantidad' => $cantidad, 'costo_unitario' => (string) $productos[$i]->costo];
        $recibir->ejecutar($comprar->ejecutar(['proveedor_id' => $proveedor->id, 'fecha' => today()], [$item(0, 6), $item(3, 10)], $actor), $actor);
        $comprar->ejecutar(['proveedor_id' => $proveedor->id, 'fecha' => today()], [$item(13, 12)], $actor);

        $laPaz = ['nombre' => 'Clienta de ejemplo', 'telefono' => '70000001', 'metodo_entrega' => 'coordinada', 'ciudad_entrega' => 'la_paz', 'direccion' => 'Sopocachi'];
        $envio = ['nombre' => 'Cliente de ejemplo', 'telefono' => '70000002', 'metodo_entrega' => 'envio_por_pagar', 'departamento' => 'cochabamba', 'ciudad' => 'Cochabamba'];

        $vendido = $confirmar->ejecutar($pedir->ejecutar($laPaz, [$productos[0]->id => 1, $productos[3]->id => 2]), $actor);
        $cobrar->ejecutar($vendido, MetodoPago::Qr, $vendido->saldo(), null, $actor);
        $confirmar->ejecutar($pedir->ejecutar($envio, [$productos[5]->id => 1]), $actor);
        $pedir->ejecutar([...$laPaz, 'ciudad_entrega' => 'el_alto', 'direccion' => 'Ciudad Satélite'], [$productos[11]->id => 1, $productos[2]->id => 1]);
    }
}
