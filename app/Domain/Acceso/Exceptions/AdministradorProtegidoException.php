<?php

namespace App\Domain\Acceso\Exceptions;

use RuntimeException;

/** Una operación sobre el personal del panel que dejaría el sistema sin acceso; el mensaje se muestra tal cual. */
class AdministradorProtegidoException extends RuntimeException
{
    public static function propiaCuenta(): self
    {
        return new self('No puedes inactivar tu propia cuenta.');
    }

    public static function ultimoSuperAdministrador(): self
    {
        return new self('Debe quedar al menos un super administrador activo.');
    }

    public static function soloUnSuperAsignaSuper(): self
    {
        return new self('Sólo un super administrador puede dar o quitar el rol «Super administrador».');
    }
}
