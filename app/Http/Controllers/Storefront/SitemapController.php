<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogo\Queries\ProductoTiendaQuery;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/** `/sitemap.xml` y `/robots.txt`. */
class SitemapController extends Controller
{
    /** Tope del estándar por archivo. */
    private const MAXIMO = 50000;

    public function sitemap(ProductoTiendaQuery $productos, ArbolCategorias $arbol): Response
    {
        $visibles = $arbol->idsVisibles();

        return response()->view('sitemap', [
            'categorias' => $arbol->enOrden()->whereIn('id', $visibles)->pluck('slug'),
            'productos' => $productos->visibles()->orderByDesc('id')->limit(self::MAXIMO - 1000)->get(['id', 'slug', 'updated_at']),
        ])->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lineas = ['User-agent: *', 'Disallow: /admin', 'Disallow: /carrito', 'Disallow: /pedido', 'Disallow: /profile', 'Disallow: /dashboard', '', 'Sitemap: '.route('storefront.sitemap')];

        return response(implode("\n", $lineas)."\n")->header('Content-Type', 'text/plain');
    }
}
