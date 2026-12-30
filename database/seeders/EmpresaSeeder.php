<?php

namespace Database\Seeders;

use App\Domain\Tienda\Models\Empresa;
use Illuminate\Database\Seeder;

/**
 * Fila única de `empresa`, con los valores por defecto de la tabla. Idempotente: si ya existe no toca nada. El
 * contacto, los datos legales y el logo quedan vacíos hasta tener los reales.
 */
class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        Empresa::actual();
    }
}
