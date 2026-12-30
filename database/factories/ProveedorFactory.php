<?php

namespace Database\Factories;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Compra\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proveedor>
 */
class ProveedorFactory extends Factory
{
    protected $model = Proveedor::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['nombre' => fake()->unique()->company(), 'estado' => EstadoRegistro::Activo];
    }
}
