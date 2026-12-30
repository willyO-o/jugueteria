<?php

namespace App\Http\Requests\Admin;

use App\Domain\Pedido\Enums\CanalVenta;
use App\Domain\Pedido\Enums\MetodoEntrega;
use App\Domain\Pedido\Enums\MetodoPago;
use App\Domain\Tienda\Enums\Departamento;
use App\Support\Celular;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El permiso lo exige el controlador. */
class PedidoInternoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // En la edición de un pedido el canal no viaja: ya está fijado.
            'canal' => [Rule::requiredIf($this->route('pedido') === null), Rule::in([CanalVenta::Mostrador->value, CanalVenta::Whatsapp->value])],
            'nombre' => [Rule::requiredIf($this->conEntrega() || $this->filled('telefono')), 'nullable', 'string', 'max:150'],
            'telefono' => [Rule::requiredIf($this->conEntrega()), 'nullable', Celular::REGLA],
            'metodo_entrega' => [Rule::requiredIf($this->conEntrega()), 'nullable', Rule::in([MetodoEntrega::Coordinada->value, MetodoEntrega::EnvioPorPagar->value])],
            'ciudad' => [Rule::requiredIf($this->conEntrega()), 'nullable', 'string', 'max:80'],
            'departamento' => ['nullable', Rule::enum(Departamento::class)],
            'direccion' => ['nullable', 'string', 'max:250'],
            'costo_envio' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999'],
            'descuento' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'nota_interna' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('producto', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:10000'],
            'pago' => ['nullable', 'array'],
            'pago.metodo' => ['required_with:pago', Rule::enum(MetodoPago::class)],
            'pago.monto' => ['required_with:pago', 'numeric', 'decimal:0,2', 'gt:0'],
            'pago.referencia' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['telefono' => Celular::normalizar($this->input('telefono')) ?: null]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['telefono' => 'celular', 'items' => 'productos', 'items.*.cantidad' => 'cantidad', 'pago.monto' => 'monto', 'pago.metodo' => 'método de pago', 'costo_envio' => 'costo de entrega'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['items.required' => 'Agrega al menos un producto.', 'telefono.regex' => 'Escribe un celular boliviano de 8 dígitos (empieza en 6 o 7).'];
    }

    /** @return array<string, mixed> */
    public function datosPedido(): array
    {
        return $this->safe()->except(['items', 'pago']);
    }

    /** @return array<int, int> producto_id => cantidad */
    public function cantidades(): array
    {
        return array_column(array_map(
            fn (array $item) => ['id' => (int) $item['producto_id'], 'cantidad' => (int) $item['cantidad']],
            $this->validated('items'),
        ), 'cantidad', 'id');
    }

    private function conEntrega(): bool
    {
        return $this->input('canal') !== CanalVenta::Mostrador->value;
    }
}
