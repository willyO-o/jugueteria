<?php

namespace App\Http\Resources\Storefront;

use App\Domain\Catalogo\Models\Producto;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Producto en las grillas públicas. Nunca expone el costo ni el stock exacto.
 *
 * @mixin Producto
 */
class ProductoTarjetaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'marca' => $this->marca_id === null ? null : $this->marca->nombre,
            'precio' => Dinero::bob($this->precio_venta),
            'precioAntes' => $this->enOferta() ? Dinero::bob($this->precio) : null,
            'descuento' => $this->enOferta() ? (int) round(100 - ((float) $this->precio_oferta / (float) $this->precio * 100)) : null,
            'edad' => $this->edadRecomendada(),
            'agotado' => $this->stock <= 0,
            'imagenUrl' => $this->portada?->url,
        ];
    }
}
