<?php

namespace App\Http\Requests\Admin;

use App\Support\Celular;
use Illuminate\Foundation\Http\FormRequest;

/** El permiso lo exige el controlador. */
class EmpresaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre_comercial' => ['required', 'string', 'max:80'],
            'eslogan' => ['nullable', 'string', 'max:140'],
            'whatsapp' => ['nullable', Celular::REGLA],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo_contacto' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'horario_atencion' => ['nullable', 'string', 'max:150'],
            'mensaje_entrega' => ['nullable', 'string', 'max:300'],
            'facebook' => ['nullable', 'url:https', 'max:200'],
            'instagram' => ['nullable', 'url:https', 'max:200'],
            'tiktok' => ['nullable', 'url:https', 'max:200'],
            'meta_descripcion' => ['nullable', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'quitar_logo' => ['boolean'],
            'quitar_favicon' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['whatsapp' => Celular::normalizar($this->input('whatsapp')) ?: null]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['whatsapp.regex' => 'Escribe un celular boliviano de 8 dígitos (empieza en 6 o 7).'];
    }
}
