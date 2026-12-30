<?php

namespace Database\Factories;

use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Catalogo\Models\Categoria;
use App\Domain\Catalogo\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Nace publicado y con 10 unidades: lo que casi toda prueba necesita.
 *
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nombre = fake()->unique()->words(3, true);

        return [
            'categoria_id' => Categoria::factory(),
            'nombre' => Str::ucfirst($nombre),
            'slug' => Str::slug($nombre),
            'codigo' => fake()->unique()->bothify('JG-#####'),
            'precio' => '100.00',
            'costo' => '60.00',
            'stock' => 10,
            'stock_minimo' => 2,
            'estado' => EstadoProducto::Publicado,
            'publicado_en' => now(),
        ];
    }

    public function borrador(): static
    {
        return $this->state(['estado' => EstadoProducto::Borrador, 'publicado_en' => null]);
    }

    public function agotado(): static
    {
        return $this->state(['stock' => 0]);
    }
}
