<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalogo\Enums\EstadoRegistro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class ProveedorRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('proveedor', 'nombre')->ignore($this->route('proveedor'))],
            'contacto' => ['nullable', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:150'],
            'nit' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'nota' => ['nullable', 'string', 'max:500'],
            'estado' => ['required', Rule::enum(EstadoRegistro::class)],
        ];
    }
}
