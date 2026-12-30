<?php

namespace App\Domain\Catalogo\Enums;

enum EstadoProducto: string
{
    case Borrador = 'BORRADOR';
    case Publicado = 'PUBLICADO';
    case Archivado = 'ARCHIVADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Publicado => 'Publicado',
            self::Archivado => 'Archivado',
        };
    }
}
