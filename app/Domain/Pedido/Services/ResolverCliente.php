<?php

namespace App\Domain\Pedido\Services;

use App\Domain\Pedido\Models\Cliente;

/**
 * Encuentra o crea al cliente por su celular. A uno que ya existe sólo le completa lo que falta: el formulario
 * público no puede cambiar los datos de otra persona con sólo escribir su número.
 */
class ResolverCliente
{
    /** @param  array{nombre?: string|null, telefono?: string|null, ciudad?: string|null, direccion?: string|null}  $datos */
    public function ejecutar(array $datos): ?Cliente
    {
        if (blank($datos['telefono'] ?? null)) {
            return null;
        }

        $cliente = Cliente::query()->createOrFirst(['telefono' => $datos['telefono']], ['nombre' => $datos['nombre'] ?? 'Sin nombre']);

        foreach (['ciudad', 'direccion'] as $campo) {
            if (blank($cliente->{$campo}) && filled($datos[$campo] ?? null)) {
                $cliente->{$campo} = $datos[$campo];
            }
        }

        $cliente->save();

        return $cliente;
    }
}
