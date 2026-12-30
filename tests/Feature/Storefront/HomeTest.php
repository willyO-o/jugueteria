<?php

namespace Tests\Feature\Storefront;

use App\Domain\Tienda\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_es_publica_y_usa_el_nombre_guardado_en_empresa(): void
    {
        Empresa::actual()->update(['nombre_comercial' => 'Otro nombre']);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Home')
                ->where('marca.nombre', 'Otro nombre')
                ->where('admin', null)
                ->where('auth.can', null));
    }
}
