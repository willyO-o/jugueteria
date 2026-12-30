<?php

namespace App\Http\Resources\Admin;

use App\Domain\Catalogo\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Producto para el panel. El costo sólo viaja a quien tiene `productos.costos`.
 *
 * @mixin Producto
 */
class ProductoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'codigo' => $this->codigo,
            'codigoBarras' => $this->codigo_barras,
            'descripcion' => $this->descripcion,
            'categoriaId' => $this->categoria_id,
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria->nombre),
            'marcaId' => $this->marca_id,
            'marca' => $this->marca_id === null ? null : $this->whenLoaded('marca', fn () => $this->marca->nombre),
            'precio' => $this->precio,
            'precioOferta' => $this->precio_oferta,
            'precioVenta' => $this->precio_venta,
            'stock' => $this->stock,
            'stockMinimo' => $this->stock_minimo,
            'stockBajo' => $this->stock <= $this->stock_minimo,
            'edadDesde' => $this->edad_desde,
            'edadHasta' => $this->edad_hasta,
            'destacado' => $this->destacado,
            'estado' => $this->estado->value,
            'estadoLabel' => $this->estado->etiqueta(),
            'portadaUrl' => $this->whenLoaded('portada', fn () => $this->portada?->url),
            'imagenes' => $this->whenLoaded('imagenes', fn () => $this->imagenes->map(fn ($i) => ['id' => $i->id, 'url' => $i->url])->values()->all()),
            $this->mergeWhen((bool) $request->user('admin')?->can('productos.costos'), fn () => ['costo' => $this->costo]),
        ];
    }
}
