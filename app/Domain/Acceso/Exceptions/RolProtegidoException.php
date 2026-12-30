<?php

namespace App\Domain\Acceso\Exceptions;

use RuntimeException;

/** Una operación sobre un rol que las reglas no permiten (rol base, súper administrador, rol en uso); el mensaje se muestra tal cual. */
class RolProtegidoException extends RuntimeException
{
    public static function superNoEditable(): self
    {
        return new self('El rol «Super administrador» tiene acceso total y no se puede modificar.');
    }

    public static function baseNoSeRenombra(): self
    {
        return new self('Un rol base no se puede renombrar: el sistema lo reconoce por su nombre. Puedes ajustar sus permisos.');
    }

    public static function baseNoSeElimina(): self
    {
        return new self('Un rol base no se puede eliminar. Puedes ajustar sus permisos o restablecer los sugeridos.');
    }

    public static function enUso(int $usuarios): self
    {
        $quien = $usuarios === 1 ? '1 usuario' : "{$usuarios} usuarios";

        return new self("Este rol lo tiene {$quien}: quítaselo antes de eliminarlo.");
    }

    public static function noEsBase(): self
    {
        return new self('Sólo los roles base tienen permisos sugeridos que restablecer.');
    }
}
