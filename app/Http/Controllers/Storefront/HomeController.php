<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogo\Queries\ProductoTiendaQuery;
use App\Domain\Tienda\Models\Empresa;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductoTarjetaResource;
use App\Support\MetaPublica;
use Inertia\Inertia;
use Inertia\Response;

/** Portada de la tienda. Las categorías llegan en el prop compartido `tienda`. */
class HomeController extends Controller
{
    public function __invoke(ProductoTiendaQuery $productos): Response
    {
        $empresa = Empresa::actual();

        return Inertia::render('Storefront/Home', [
            'seoMeta' => MetaPublica::para(
                ($empresa->nombre_comercial ?: config('app.name')).': juguetes en La Paz y El Alto',
                $empresa->meta_descripcion ?: 'Compra juguetes en línea y coordina por WhatsApp. Entregas en La Paz y El Alto, y envíos por pagar al resto de Bolivia.',
            ),
            'destacados' => ProductoTarjetaResource::collection($productos->destacados(8))->resolve(),
            'recientes' => ProductoTarjetaResource::collection($productos->catalogo([])->limit(12)->get())->resolve(),
        ]);
    }
}
