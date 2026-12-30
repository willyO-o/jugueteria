<?php

namespace App\Domain\Catalogo\Actions;

use App\Domain\Catalogo\Models\Marca;
use App\Support\GuardaImagen;
use App\Support\ReglaDeNegocioException;
use App\Support\SlugUnico;
use Illuminate\Http\UploadedFile;

class GuardarMarca
{
    public function __construct(private readonly GuardaImagen $imagenes) {}

    /** @param  array<string, mixed>  $datos */
    public function ejecutar(array $datos, ?Marca $marca = null, ?UploadedFile $logo = null, bool $quitarLogo = false): Marca
    {
        $marca ??= new Marca;
        $logoAnterior = $marca->logo;

        if (! $marca->exists || $marca->nombre !== $datos['nombre']) {
            $marca->slug = SlugUnico::para(Marca::class, $datos['nombre'], $marca->id);
        }

        $marca->fill($datos);

        if ($logo !== null) {
            $marca->logo = $this->imagenes->guardar($logo, 'marcas', 600);
        } elseif ($quitarLogo) {
            $marca->logo = null;
        }

        $marca->save();

        if ($logoAnterior !== $marca->logo) {
            $this->imagenes->borrar($logoAnterior);
        }

        return $marca;
    }

    public function eliminar(Marca $marca): void
    {
        if ($marca->productos()->exists()) {
            throw new ReglaDeNegocioException("«{$marca->nombre}» tiene productos: cámbialos de marca o inactívala.");
        }

        $marca->delete();
        $this->imagenes->borrar($marca->logo);
    }
}
