<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class MarcaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('marca', 'nombre')->ignore($this->route('marca'))],
            'estado' => ['required', Rule::enum(EstadoRegistro::class)],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'quitar_logo' => ['boolean'],
        ];
    }
}
