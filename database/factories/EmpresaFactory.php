<?php

namespace Database\Factories;

use App\Domain\Tienda\Enums\Moneda;
use App\Domain\Tienda\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre_comercial' => 'Mariplace',
            'moneda' => Moneda::Boliviano->value,
            'idioma' => 'es-BO',
            'zona_horaria' => 'America/La_Paz',
        ];
    }
}
