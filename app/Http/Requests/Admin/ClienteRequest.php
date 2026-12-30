<?php

namespace App\Http\Requests\Admin;

use App\Support\Celular;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class ClienteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'telefono' => ['required', Celular::REGLA, Rule::unique('cliente', 'telefono')->ignore($this->route('cliente'))],
            'correo' => ['nullable', 'email', 'max:150'],
            'nit' => ['nullable', 'string', 'max:30'],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'direccion' => ['nullable', 'string', 'max:250'],
            'nota' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['telefono' => Celular::normalizar($this->input('telefono'))]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['telefono.regex' => 'Escribe un celular boliviano de 8 dígitos (empieza en 6 o 7).', 'telefono.unique' => 'Ya hay un cliente con ese celular.'];
    }
}
