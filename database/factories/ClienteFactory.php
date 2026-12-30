<?php

namespace Database\Factories;

use App\Domain\Pedido\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['nombre' => fake()->name(), 'telefono' => '7'.fake()->unique()->numerify('#######')];
    }
}
