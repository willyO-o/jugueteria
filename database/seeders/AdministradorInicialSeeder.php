<?php

namespace Database\Seeders;

use App\Domain\Acceso\Enums\EstadoCuenta;
use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Illuminate\Database\Seeder;

/**
 * Primer acceso al panel: un super administrador para empezar. Es idempotente (vuelve a
 * dejarlo activo y con su rol, pero NO le repone la contraseña si ya la cambió).
 *
 * Sólo para desarrollo: en producción siembra los roles y permisos y nada más; el acceso real se crea con
 * `php artisan administrador:crear`.
 */
class AdministradorInicialSeeder extends Seeder
{
    public const EMAIL = 'admin@mariplace.test';

    public const PASSWORD_INICIAL = 'admin123';

    public function run(): void
    {
        $this->call(RolesYPermisosSeeder::class);

        // La contraseña de arranque es pública (está en el código): en producción no se crea esta cuenta.
        if (app()->isProduction()) {
            return;
        }

        $administrador = Administrador::query()->firstOrNew(['email' => self::EMAIL]);

        if (! $administrador->exists) {
            $administrador->password = self::PASSWORD_INICIAL;
        }

        $administrador->fill([
            'nombre' => $administrador->nombre ?: 'Administrador',
            'estado' => EstadoCuenta::Activo->value,
        ])->save();

        $administrador->syncRoles([CatalogoPermisos::ROL_SUPER]);
    }
}
