<?php

namespace App\Domain\Catalogo\Actions;

use App\Domain\Catalogo\Models\Categoria;
use App\Support\GuardaImagen;
use App\Support\ReglaDeNegocioException;
use App\Support\SlugUnico;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Alta, edición (incluido mover una rama entera a otro padre) y eliminación de categorías. */
class GuardarCategoria
{
    public function __construct(private readonly GuardaImagen $imagenes) {}

    /** @param  array<string, mixed>  $datos */
    public function ejecutar(array $datos, ?Categoria $categoria = null, ?UploadedFile $imagen = null, bool $quitarImagen = false): Categoria
    {
        $categoria ??= new Categoria;
        $imagenAnterior = $categoria->imagen;

        DB::transaction(function () use ($datos, $categoria, $imagen, $quitarImagen): void {
            $padre = filled($datos['categoria_padre_id'] ?? null)
                ? Categoria::query()->lockForUpdate()->findOrFail($datos['categoria_padre_id'])
                : null;

            if ($categoria->exists && $padre !== null && str_starts_with($padre->ruta, $categoria->ruta)) {
                throw new ReglaDeNegocioException('Una categoría no puede quedar dentro de sí misma ni de una de sus subcategorías.');
            }

            $rutaAnterior = $categoria->exists ? $categoria->ruta : null;
            $nivelAnterior = $categoria->nivel ?? 0;

            if (! $categoria->exists || $categoria->nombre !== $datos['nombre']) {
                $categoria->slug = SlugUnico::para(Categoria::class, $datos['nombre'], $categoria->id);
            }

            $categoria->fill([...$datos, 'categoria_padre_id' => $padre?->id, 'nivel' => $padre === null ? 0 : $padre->nivel + 1]);

            if ($imagen !== null) {
                $categoria->imagen = $this->imagenes->guardar($imagen, 'categorias', 800);
            } elseif ($quitarImagen) {
                $categoria->imagen = null;
            }

            $categoria->save();

            // La ruta lleva el id propio: en un alta sólo se conoce después de insertar.
            $categoria->ruta = ($padre->ruta ?? '/').$categoria->id.'/';
            $categoria->save();

            if ($rutaAnterior !== null && $rutaAnterior !== $categoria->ruta) {
                $this->moverRama($rutaAnterior, $categoria->ruta, $categoria->nivel - $nivelAnterior, $categoria->id);
            }
        });

        if ($imagenAnterior !== $categoria->imagen) {
            $this->imagenes->borrar($imagenAnterior);
        }

        return $categoria;
    }

    public function eliminar(Categoria $categoria): void
    {
        if ($categoria->hijas()->exists()) {
            throw new ReglaDeNegocioException("«{$categoria->nombre}» tiene subcategorías: muévelas o elimínalas primero.");
        }

        if ($categoria->productos()->exists()) {
            throw new ReglaDeNegocioException("«{$categoria->nombre}» tiene productos: cámbialos de categoría o inactívala.");
        }

        $categoria->delete();
        $this->imagenes->borrar($categoria->imagen);
    }

    /** Las descendientes heredan el nuevo camino y nivel. */
    private function moverRama(string $rutaAnterior, string $rutaNueva, int $diferenciaNivel, int $propioId): void
    {
        Categoria::query()->where('ruta', 'like', $rutaAnterior.'%')->whereKeyNot($propioId)->get(['id', 'ruta', 'nivel'])
            ->each(fn (Categoria $hija) => $hija->update([
                'ruta' => $rutaNueva.substr($hija->ruta, strlen($rutaAnterior)),
                'nivel' => $hija->nivel + $diferenciaNivel,
            ]));
    }
}
