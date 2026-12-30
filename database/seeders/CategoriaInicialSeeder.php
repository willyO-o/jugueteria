<?php

namespace Database\Seeders;

use App\Domain\Catalogo\Actions\GuardarCategoria;
use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Categoria;
use Illuminate\Database\Seeder;

/**
 * Categorías de partida, para no empezar con el catálogo vacío. Se cambian desde el panel; si ya hay alguna, no
 * toca nada.
 */
class CategoriaInicialSeeder extends Seeder
{
    private const ARBOL = [
        'Bebés' => ['Sonajeros y mordedores', 'Juguetes de baño', 'Andadores y arrastre'],
        'Construcción' => ['Bloques grandes', 'Sets para armar'],
        'Muñecas y peluches' => ['Muñecas', 'Peluches', 'Casas y accesorios'],
        'Vehículos y pistas' => ['Autos y camiones', 'Control remoto', 'Pistas y trenes'],
        'Figuras de acción' => [],
        'Juegos de mesa' => ['Cartas y tableros', 'Rompecabezas'],
        'Didácticos y arte' => ['Ciencia y experimentos', 'Dibujo y manualidades', 'Letras y números'],
        'Aire libre' => ['Pelotas', 'Bicicletas y patines', 'Agua y arena'],
    ];

    public function run(GuardarCategoria $guardar): void
    {
        if (Categoria::query()->exists()) {
            return;
        }

        foreach (array_keys(self::ARBOL) as $orden => $nombre) {
            $raiz = $guardar->ejecutar($this->datos($nombre, $orden));

            foreach (self::ARBOL[$nombre] as $ordenHija => $hija) {
                $guardar->ejecutar($this->datos($hija, $ordenHija, $raiz->id));
            }
        }
    }

    /** @return array<string, mixed> */
    private function datos(string $nombre, int $orden, ?int $padre = null): array
    {
        return ['nombre' => $nombre, 'orden' => $orden, 'categoria_padre_id' => $padre, 'estado' => EstadoRegistro::Activo];
    }
}
