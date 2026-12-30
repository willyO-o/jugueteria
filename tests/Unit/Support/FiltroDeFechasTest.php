<?php

namespace Tests\Unit\Support;

use App\Support\FiltroDeFechas;
use PHPUnit\Framework\TestCase;

class FiltroDeFechasTest extends TestCase
{
    public function test_una_fecha_real_da_los_limites_del_dia(): void
    {
        $this->assertSame('2026-09-25 00:00:00', FiltroDeFechas::inicio('2026-09-25'));
        $this->assertSame('2026-09-25 23:59:59', FiltroDeFechas::fin('2026-09-25'));
    }

    public function test_un_valor_inventado_o_vacio_se_ignora(): void
    {
        foreach ([null, '', 'no-es-fecha', '2026-13-45', '2026-02-30', '25/09/2026', '2026-9-5', "2026-09-25' or 1=1"] as $invalido) {
            $this->assertNull(FiltroDeFechas::inicio($invalido), var_export($invalido, true));
            $this->assertNull(FiltroDeFechas::fin($invalido), var_export($invalido, true));
        }
    }
}
