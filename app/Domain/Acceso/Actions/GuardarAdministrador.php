<?php

namespace App\Domain\Acceso\Actions;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Exceptions\AdministradorProtegidoException;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Support\Facades\DB;

/**
 * Alta, edición e inactivación del personal del panel. Un usuario puede tener varios roles (sus permisos son la
 * suma). Las reglas que impiden quedarse sin acceso o escalar privilegios viven aquí (no sólo en el FormRequest)
 * para que valgan por cualquier vía: nadie inactiva su propia cuenta, siempre queda al menos un super
 * administrador activo, y sólo un super administrador da o quita el rol «Super administrador» (un rol dinámico
 * con `usuarios.gestionar` no basta para convertir a alguien —ni a sí mismo— en super administrador).
 */
class GuardarAdministrador
{
    /**
     * @param  array{nombre: string, email: string, telefono?: ?string, estado?: string, password?: ?string, roles?: list<string>, rol?: string}  $datos
     *
     * @throws AdministradorProtegidoException
     */
    public function ejecutar(array $datos, ?Administrador $administrador = null, ?Administrador $actor = null): Administrador
    {
        return DB::transaction(function () use ($datos, $administrador, $actor): Administrador {
            $administrador ??= new Administrador;
            $estado = $datos['estado'] ?? EstadoCuenta::Activo->value;
            $roles = array_values(array_unique($datos['roles'] ?? (isset($datos['rol']) ? [$datos['rol']] : [])));
            $seraSuper = in_array(CatalogoPermisos::ROL_SUPER, $roles, true);

            $this->exigirQueSoloUnSuperAsigneSuper($administrador, $seraSuper, $actor);

            if ($administrador->exists) {
                $dejaDeSerSuperActivo = $estado === EstadoCuenta::Inactivo->value || ! $seraSuper;

                if ($dejaDeSerSuperActivo) {
                    $this->exigirQueNoSeaElActor($administrador, $actor, $estado);
                    $this->exigirOtroSuperActivo($administrador);
                }
            }

            $administrador->fill([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
                'estado' => $estado,
            ]);

            // En edición, contraseña vacía = conservar la actual.
            if (! empty($datos['password'])) {
                $administrador->password = $datos['password'];
            }

            $administrador->save();
            $administrador->syncRoles($roles);

            return $administrador;
        });
    }

    /** @throws AdministradorProtegidoException */
    public function alternarEstado(Administrador $administrador, ?Administrador $actor = null): Administrador
    {
        $nuevo = $administrador->estaActivo() ? EstadoCuenta::Inactivo : EstadoCuenta::Activo;

        if ($nuevo === EstadoCuenta::Inactivo) {
            $this->exigirQueNoSeaElActor($administrador, $actor, $nuevo->value);
            $this->exigirOtroSuperActivo($administrador);
        }

        $administrador->update(['estado' => $nuevo->value]);

        return $administrador;
    }

    /**
     * Dar el rol «Super administrador» (o quitárselo a quien lo tiene) exige que quien opera lo sea. Sin actor (seeders,
     * consola) no se aplica.
     *
     * @throws AdministradorProtegidoException
     */
    private function exigirQueSoloUnSuperAsigneSuper(Administrador $administrador, bool $seraSuper, ?Administrador $actor): void
    {
        if ($actor === null || $actor->hasRole(CatalogoPermisos::ROL_SUPER)) {
            return;
        }

        $esSuper = $administrador->exists && $administrador->hasRole(CatalogoPermisos::ROL_SUPER);

        if ($seraSuper !== $esSuper) {
            throw AdministradorProtegidoException::soloUnSuperAsignaSuper();
        }
    }

    /** @throws AdministradorProtegidoException */
    private function exigirQueNoSeaElActor(Administrador $administrador, ?Administrador $actor, string $estado): void
    {
        if ($estado === EstadoCuenta::Inactivo->value && $actor !== null && $actor->is($administrador)) {
            throw AdministradorProtegidoException::propiaCuenta();
        }
    }

    /** @throws AdministradorProtegidoException */
    private function exigirOtroSuperActivo(Administrador $administrador): void
    {
        if (! $administrador->hasRole(CatalogoPermisos::ROL_SUPER) || ! $administrador->estaActivo()) {
            return;
        }

        $otrosSuperActivos = Administrador::query()
            ->activos()
            ->whereKeyNot($administrador->getKey())
            ->role(CatalogoPermisos::ROL_SUPER, Administrador::GUARD)
            ->exists();

        if (! $otrosSuperActivos) {
            throw AdministradorProtegidoException::ultimoSuperAdministrador();
        }
    }
}
