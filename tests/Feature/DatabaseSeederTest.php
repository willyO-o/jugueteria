<?php

namespace Tests\Feature;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Domain\Tienda\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_completo_corre_dos_veces_sin_duplicar(): void
    {
        $this->seed();
        $this->seed();

        $this->assertTrue(Administrador::query()->sole()->hasRole(CatalogoPermisos::ROL_SUPER));
        $this->assertSame('Mariplace', Empresa::query()->sole()->nombre_comercial);
    }
}
