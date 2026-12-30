<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Sin `WithoutModelEvents` a propósito: rompe la caché de permisos de spatie (ver `.ai/rules/database.md`). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Roles, permisos y el primer acceso al panel. En producción crea el acceso real con
            // `php artisan administrador:crear`.
            AdministradorInicialSeeder::class,
            EmpresaSeeder::class,
            CategoriaInicialSeeder::class,
        ]);
    }
}
