<?php

namespace App\Http\Requests\Storefront;

use App\Domain\Pedido\Enums\CiudadEntrega;
use App\Domain\Pedido\Enums\MetodoEntrega;
use App\Domain\Tienda\Enums\Departamento;
use App\Support\Celular;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Datos de contacto y entrega con los que se cierra el carrito. */
class PedidoWebRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['telefono' => Celular::normalizar($this->input('telefono'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $coordinada = MetodoEntrega::Coordinada->value;
        $envio = MetodoEntrega::EnvioPorPagar->value;

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'telefono' => ['required', Celular::REGLA],
            'metodo_entrega' => ['required', Rule::in([$coordinada, $envio])],
            'ciudad_entrega' => ["required_if:metodo_entrega,{$coordinada}", 'nullable', Rule::enum(CiudadEntrega::class)],
            'departamento' => ["required_if:metodo_entrega,{$envio}", 'nullable', Rule::enum(Departamento::class)],
            'ciudad' => ["required_if:metodo_entrega,{$envio}", 'nullable', 'string', 'max:80'],
            'direccion' => ['nullable', 'string', 'max:250'],
            'nota' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe tu nombre.',
            'telefono.required' => 'Escribe tu número de WhatsApp.',
            'telefono.regex' => 'Escribe un celular de 8 dígitos (empieza en 6 o 7).',
            'metodo_entrega.required' => 'Elige cómo quieres recibir tu pedido.',
            'ciudad_entrega.required_if' => 'Elige La Paz o El Alto.',
            'departamento.required_if' => 'Elige el departamento.',
            'ciudad.required_if' => 'Escribe la ciudad de destino.',
        ];
    }
}
