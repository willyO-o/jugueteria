<?php

namespace Database\Factories;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Marca;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Marca>
 */
class MarcaFactory extends Factory
{
    protected $model = Marca::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nombre = fake()->unique()->company();

        return ['nombre' => $nombre, 'slug' => Str::slug($nombre), 'estado' => EstadoRegistro::Activo];
    }
}
