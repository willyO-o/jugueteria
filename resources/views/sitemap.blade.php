{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('storefront.home') }}</loc></url>
    <url><loc>{{ route('storefront.catalogo') }}</loc></url>
@foreach ($categorias as $slug)
    <url><loc>{{ route('storefront.categoria', $slug) }}</loc></url>
@endforeach
@foreach ($productos as $producto)
    <url><loc>{{ route('storefront.producto', $producto->slug) }}</loc><lastmod>{{ $producto->updated_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
