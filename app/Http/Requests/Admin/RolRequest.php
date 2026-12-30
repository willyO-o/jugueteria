<?php

namespace App\Http\Requests\Admin;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/**
 * Alta y edición de un rol del panel con su matriz de permisos. El permiso (`roles.gestionar`) lo exige el
 * controlador; las reglas que protegen roles base y el súper administrador viven en `GuardarRol`.
 */
class RolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => is_string($this->input('nombre')) ? trim($this->input('nombre')) : $this->input('nombre'),
            'permisos' => array_values(array_filter((array) $this->input('permisos', []), 'is_string')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Role|null $actual */
        $actual = $this->route('rol');

        return [
            'nombre' => [
                'required', 'string', 'min:3', 'max:60',
                Rule::unique('roles', 'name')->where('guard_name', Administrador::GUARD)->ignore($actual?->getKey()),
                // Nadie crea otro rol con el nombre del súper administrador (ni renombra uno a ese nombre).
                Rule::notIn($actual?->name === CatalogoPermisos::ROL_SUPER ? [] : [CatalogoPermisos::ROL_SUPER]),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'permisos' => ['array'],
            'permisos.*' => ['string', Rule::in(CatalogoPermisos::permisos())],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['nombre' => 'nombre del rol', 'descripcion' => 'descripción', 'permisos.*' => 'permiso'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un rol con ese nombre.',
            'nombre.not_in' => 'Ese nombre está reservado para el súper administrador.',
        ];
    }

    /** @return array{nombre: string, descripcion: ?string, permisos: list<string>} */
    public function datosRol(): array
    {
        $datos = $this->validated();

        return [
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'] ?? null,
            'permisos' => $datos['permisos'] ?? [],
        ];
    }
}
