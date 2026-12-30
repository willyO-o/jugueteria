<?php

namespace App\Console\Commands;

use App\Domain\Acceso\Actions\GuardarAdministrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea el primer acceso al panel (o uno más) desde la consola: en producción no hay contraseñas
 * sembradas. Deja al día los roles y permisos antes de asignar el rol.
 */
class CrearAdministrador extends Command
{
    protected $signature = 'administrador:crear
        {--nombre= : Nombre completo}
        {--email= : Correo de acceso}
        {--password= : Contraseña (si se omite, se pide sin mostrarla)}
        {--rol=Super administrador : Rol del administrador}';

    protected $description = 'Crea un usuario del panel administrativo';

    public function handle(GuardarAdministrador $guardar): int
    {
        $this->call('db:seed', ['--class' => RolesYPermisosSeeder::class, '--force' => true]);

        $datos = [
            'nombre' => $this->option('nombre') ?: $this->ask('Nombre'),
            'email' => strtolower((string) ($this->option('email') ?: $this->ask('Correo'))),
            'password' => $this->option('password') ?: $this->secret('Contraseña (mínimo 8 caracteres)'),
            'rol' => $this->option('rol'),
        ];

        $validador = Validator::make($datos, [
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:administrador,email'],
            'password' => ['required', Password::defaults()],
            'rol' => ['required', 'in:'.implode(',', CatalogoPermisos::nombresDeRoles())],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $administrador = $guardar->ejecutar($datos);

        $this->info("Listo: {$administrador->email} entra al panel como {$datos['rol']}.");

        return self::SUCCESS;
    }
}
