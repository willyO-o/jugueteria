<?php

namespace Database\Factories;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use App\Domain\Catalogo\Models\Categoria;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Categoria>
 */
class CategoriaFactory extends Factory
{
    protected $model = Categoria::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nombre = fake()->unique()->words(2, true);

        return ['nombre' => Str::ucfirst($nombre), 'slug' => Str::slug($nombre), 'estado' => EstadoRegistro::Activo, 'nivel' => 0, 'orden' => 0];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Categoria $categoria): void {
            $padre = $categoria->categoria_padre_id === null ? null : Categoria::query()->find($categoria->categoria_padre_id);
            $categoria->update(['ruta' => ($padre->ruta ?? '/').$categoria->id.'/', 'nivel' => $padre === null ? 0 : $padre->nivel + 1]);
        });
    }

    public function hijaDe(Categoria $padre): static
    {
        return $this->state(['categoria_padre_id' => $padre->id]);
    }

    public function inactiva(): static
    {
        return $this->state(['estado' => EstadoRegistro::Inactivo]);
    }
}
