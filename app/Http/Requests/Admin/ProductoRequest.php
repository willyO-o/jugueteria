<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalogo\Enums\EstadoProducto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class ProductoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:160'],
            'categoria_id' => ['required', 'integer', Rule::exists('categoria', 'id')],
            'marca_id' => ['nullable', 'integer', Rule::exists('marca', 'id')],
            'codigo' => ['nullable', 'string', 'max:40', Rule::unique('producto', 'codigo')->ignore($this->route('producto'))],
            'codigo_barras' => ['nullable', 'string', 'max:60', Rule::unique('producto', 'codigo_barras')->ignore($this->route('producto'))],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'precio_oferta' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'lt:precio'],
            'costo' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'stock_inicial' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
            'edad_desde' => ['nullable', 'integer', 'min:0', 'max:99'],
            'edad_hasta' => ['nullable', 'integer', 'min:0', 'max:99', Rule::when($this->filled('edad_desde'), 'gte:edad_desde')],
            'destacado' => ['required', 'boolean'],
            'estado' => ['required', Rule::enum(EstadoProducto::class)],
            // Orden final de la galería: ids guardados y `nueva:{indice}` de `nuevas`.
            'galeria' => ['nullable', 'array', 'max:10'],
            'galeria.*' => ['string', 'regex:/^(\d+|nueva:\d+)$/', 'distinct'],
            'nuevas' => ['nullable', 'array', 'max:10'],
            'nuevas.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'categoria_id' => 'categoría', 'marca_id' => 'marca', 'codigo' => 'código', 'codigo_barras' => 'código de barras',
            'precio_oferta' => 'precio de oferta', 'stock_minimo' => 'stock mínimo', 'stock_inicial' => 'stock inicial',
            'edad_desde' => 'edad desde', 'edad_hasta' => 'edad hasta', 'nuevas.*' => 'imagen', 'descripcion' => 'descripción',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['precio_oferta.lt' => 'La oferta debe ser menor que el precio normal.'];
    }

    /** @return array<string, mixed> los campos de la tabla, sin galería, costo ni stock */
    public function datosProducto(): array
    {
        return $this->safe()->except(['galeria', 'nuevas', 'costo', 'stock_inicial']);
    }
}
