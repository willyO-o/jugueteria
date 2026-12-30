<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class CompraRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'proveedor_id' => ['required', 'integer', Rule::exists('proveedor', 'id')],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'numero_documento' => ['nullable', 'string', 'max:60'],
            'nota' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('producto', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.costo_unitario' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'proveedor_id' => 'proveedor', 'numero_documento' => 'documento', 'items' => 'productos',
            'items.*.producto_id' => 'producto', 'items.*.cantidad' => 'cantidad', 'items.*.costo_unitario' => 'costo',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['items.required' => 'Agrega al menos un producto.', 'items.*.producto_id.distinct' => 'Hay un producto repetido: junta sus cantidades en una línea.'];
    }
}
