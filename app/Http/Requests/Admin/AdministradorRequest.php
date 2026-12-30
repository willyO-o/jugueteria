<?php

namespace App\Http\Requests\Admin;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Alta y edición del personal del panel (el mismo formulario). El permiso (`usuarios.gestionar`) lo exige el
 * controlador. En edición la contraseña es opcional. Un usuario puede tener VARIOS roles (`roles[]`, al menos
 * uno): sus permisos son la suma de todos. `rol` (uno solo, el formato anterior) se sigue aceptando.
 */
class AdministradorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('roles') && $this->filled('rol')) {
            $this->merge(['roles' => [$this->input('rol')]]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Administrador|null $actual */
        $actual = $this->route('administrador');

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:150',
                Rule::unique('administrador', 'email')->ignore($actual?->getKey())->whereNull('deleted_at'),
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'estado' => ['nullable', Rule::enum(EstadoCuenta::class)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'distinct', Rule::exists('roles', 'name')->where('guard_name', Administrador::GUARD)],
            'password' => [$actual === null ? 'required' : 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['nombre' => 'nombre', 'email' => 'correo', 'roles' => 'roles', 'roles.*' => 'rol', 'password' => 'contraseña'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['roles.required' => 'Elige al menos un rol.', 'roles.min' => 'Elige al menos un rol.'];
    }

    /** @return array{nombre: string, email: string, telefono: ?string, estado: string, roles: list<string>, password: ?string} */
    public function datosAdministrador(): array
    {
        $datos = $this->validated();

        return [
            'nombre' => trim($datos['nombre']),
            'email' => $datos['email'],
            'telefono' => filled($datos['telefono'] ?? null) ? trim($datos['telefono']) : null,
            'estado' => $datos['estado'] ?? EstadoCuenta::Activo->value,
            'roles' => array_values(array_unique($datos['roles'])),
            'password' => $datos['password'] ?? null,
        ];
    }
}
