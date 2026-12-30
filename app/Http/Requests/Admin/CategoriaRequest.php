<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class CategoriaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'categoria_padre_id' => ['nullable', 'integer', Rule::exists('categoria', 'id')],
            'descripcion' => ['nullable', 'string', 'max:300'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'estado' => ['required', Rule::enum(EstadoRegistro::class)],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'quitar_imagen' => ['boolean'],
        ];
    }
}
