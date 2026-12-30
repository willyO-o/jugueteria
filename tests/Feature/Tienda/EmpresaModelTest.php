<?php

namespace Tests\Feature\Tienda;

use App\Domain\Tienda\Enums\Moneda;
use App\Domain\Tienda\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EmpresaModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_actual_crea_la_fila_unica_con_los_valores_por_defecto(): void
    {
        $empresa = Empresa::actual();

        $this->assertSame(Moneda::Boliviano, $empresa->moneda);
        $this->assertTrue($empresa->is(Empresa::actual()));
        $this->assertDatabaseCount('empresa', 1);
    }

    public function test_no_admite_una_segunda_fila(): void
    {
        Empresa::actual();

        $this->expectException(RuntimeException::class);

        Empresa::factory()->create();
    }
}
