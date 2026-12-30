<?php

namespace Database\Factories;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<Administrador>
 */
class AdministradorFactory extends Factory
{
    protected $model = Administrador::class;

    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // Ya hasheada: el cast `hashed` del modelo no la vuelve a hashear.
            'password' => static::$password ??= Hash::make('password'),
            'telefono' => null,
            'estado' => EstadoCuenta::Activo->value,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(['estado' => EstadoCuenta::Inactivo->value]);
    }

    /** Crea el rol (si no existe) y se lo asigna al administrador. */
    public function conRol(string $rol): static
    {
        return $this->afterCreating(function (Administrador $administrador) use ($rol): void {
            $administrador->assignRole(
                Role::findOrCreate($rol, Administrador::GUARD),
            );
        });
    }
}
