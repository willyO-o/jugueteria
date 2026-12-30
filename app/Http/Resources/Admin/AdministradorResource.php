<?php

namespace App\Http\Resources\Admin;

use App\Domain\Acceso\Models\Administrador;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Administrador
 */
class AdministradorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'iniciales' => $this->iniciales(),
            'estado' => $this->estado->value,
            'estadoLabel' => $this->estado->etiqueta(),
            'activo' => $this->estaActivo(),
            // Todos sus roles (sus permisos son la suma); `rol` = el primero, por compatibilidad.
            'roles' => $this->roles->pluck('name')->values()->all(),
            'rol' => $this->roles->first()?->name,
            'ultimoAcceso' => $this->ultimo_acceso_en?->diffForHumans(),
            'esYo' => $request->user('admin')?->is($this->resource) ?? false,
        ];
    }
}
