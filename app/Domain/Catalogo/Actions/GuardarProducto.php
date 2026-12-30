<?php

namespace App\Domain\Catalogo\Actions;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Catalogo\Enums\EstadoProducto;
use App\Domain\Catalogo\Models\Producto;
use App\Domain\Compra\Models\CompraItem;
use App\Domain\Inventario\Enums\TipoMovimiento;
use App\Domain\Inventario\Services\LibroDeInventario;
use App\Domain\Pedido\Models\PedidoItem;
use App\Support\GuardaImagen;
use App\Support\ReglaDeNegocioException;
use App\Support\SlugUnico;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Alta, edición y eliminación de productos, con su galería. El stock sólo se fija aquí en el alta. */
class GuardarProducto
{
    public function __construct(
        private readonly GuardaImagen $imagenes,
        private readonly LibroDeInventario $libro,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<int|string>  $galeria  orden final: el id de una imagen guardada o `nueva:{indice}` de `$nuevas`
     * @param  array<int, UploadedFile>  $nuevas
     * @param  string|null  $costo  `null` = no tocar el costo (quien edita no puede verlo)
     */
    public function ejecutar(
        array $datos,
        array $galeria,
        array $nuevas,
        Administrador $actor,
        ?Producto $producto = null,
        ?string $costo = null,
        int $stockInicial = 0,
    ): Producto {
        $producto ??= new Producto;
        $esAlta = ! $producto->exists;
        $guardadas = [];
        $borradas = [];

        try {
            DB::transaction(function () use ($datos, $galeria, $nuevas, $actor, $producto, $costo, $stockInicial, $esAlta, &$guardadas, &$borradas): void {
                if (! $esAlta) {
                    // Trae el stock y el costo del momento: guardar la ficha nunca pisa una venta simultánea.
                    $producto->setRawAttributes(Producto::query()->lockForUpdate()->findOrFail($producto->id)->getAttributes(), true);
                }

                // El enlace público no cambia una vez publicado: rompería lo ya compartido por WhatsApp.
                if ($esAlta || ($producto->publicado_en === null && $producto->nombre !== $datos['nombre'])) {
                    $producto->slug = SlugUnico::para(Producto::class, $datos['nombre'], $producto->id);
                }

                $producto->fill($datos);

                if (blank($producto->codigo)) {
                    $producto->codigo = $this->codigoLibre();
                }

                if ($costo !== null) {
                    $producto->costo = $costo;
                }

                if ($producto->estado === EstadoProducto::Publicado && $producto->publicado_en === null) {
                    $producto->publicado_en = now();
                }

                $producto->save();

                $borradas = $this->sincronizarGaleria($producto, $galeria, $nuevas, $guardadas);

                if ($esAlta) {
                    $this->libro->registrar($producto->id, TipoMovimiento::StockInicial, $stockInicial, $actor);
                }
            });
        } catch (Throwable $error) {
            // La base volvió atrás: que no queden archivos sueltos en el disco.
            array_map($this->imagenes->borrar(...), $guardadas);

            throw $error;
        }

        array_map($this->imagenes->borrar(...), $borradas);

        return $producto->refresh();
    }

    public function eliminar(Producto $producto): void
    {
        if (PedidoItem::query()->where('producto_id', $producto->id)->exists() || CompraItem::query()->where('producto_id', $producto->id)->exists()) {
            throw new ReglaDeNegocioException("«{$producto->nombre}» ya tiene ventas o compras: archívalo para sacarlo de la tienda sin perder el historial.");
        }

        $rutas = $producto->imagenes()->pluck('imagen')->all();

        DB::transaction(function () use ($producto): void {
            $producto->movimientos()->delete();
            $producto->delete();
        });

        array_map($this->imagenes->borrar(...), $rutas);
    }

    /**
     * @param  list<int|string>  $galeria
     * @param  array<int, UploadedFile>  $nuevas
     * @param  list<string>  $guardadas  archivos escritos, por si hay que deshacer
     * @return list<string> archivos que ya no se usan
     */
    private function sincronizarGaleria(Producto $producto, array $galeria, array $nuevas, array &$guardadas): array
    {
        $actuales = $producto->imagenes()->get()->keyBy('id');
        $orden = 0;

        foreach ($galeria as $entrada) {
            if (str_starts_with((string) $entrada, 'nueva:')) {
                $archivo = $nuevas[(int) substr((string) $entrada, 6)] ?? null;

                if ($archivo !== null) {
                    $guardadas[] = $ruta = $this->imagenes->guardar($archivo, 'productos');
                    $producto->imagenes()->create(['imagen' => $ruta, 'orden' => $orden++]);
                }

                continue;
            }

            // Un id ajeno a este producto no está en `$actuales`: se ignora.
            $actuales->pull((int) $entrada)?->update(['orden' => $orden++]);
        }

        $sobrantes = $actuales->pluck('imagen')->values()->all();
        $producto->imagenes()->whereKey($actuales->keys())->delete();

        return $sobrantes;
    }

    /** Código correlativo para quien no usa códigos propios. */
    private function codigoLibre(): string
    {
        $numero = (int) Producto::query()->max('id') + 1;

        while (Producto::query()->where('codigo', $codigo = 'J'.str_pad((string) $numero, 5, '0', STR_PAD_LEFT))->exists()) {
            $numero++;
        }

        return $codigo;
    }
}
