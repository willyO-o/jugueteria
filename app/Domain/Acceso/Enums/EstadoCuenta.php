<?php

namespace App\Domain\Acceso\Enums;

/**
 * Estado de una cuenta con acceso (`administrador.estado` y `users.estado`).
 * Una cuenta INACTIVO no puede iniciar sesión y su sesión abierta se cierra en la siguiente petición.
 */
enum EstadoCuenta: string
{
    case Activo = 'ACTIVO';
    case Inactivo = 'INACTIVO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Activa',
            self::Inactivo => 'Inactiva',
        };
    }
}
