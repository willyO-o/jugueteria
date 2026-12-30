<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ $nombreMarca }}</title>

        {{-- SEO base: cada página sobrescribe título/descripción/canonical vía <SeoHead> (Inertia head) --}}
        @if ($metaDescripcion)
            <meta name="description" content="{{ $metaDescripcion }}">
        @endif
        <meta name="robots" content="index, follow">
        <meta property="og:site_name" content="{{ $nombreMarca }}">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="es_BO">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="theme-color" content="#111111">
        <link rel="canonical" href="{{ url()->current() }}">

        {{-- Favicon configurable en `empresa.favicon` (fallback: public/favicon.ico) --}}
        <link rel="icon" href="{{ $faviconUrl }}"@if(\Illuminate\Support\Str::endsWith($faviconUrl, '.svg')) type="image/svg+xml"@endif>
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

        {{-- Verificación de dominio (`empresa.verificacion_google`); sólo en la parte pública. --}}
        @if ($verificacionGoogle)
            <meta name="google-site-verification" content="{{ $verificacionGoogle }}">
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        {{-- Panel admin: fija el tema antes del primer paint para evitar parpadeo (no afecta al storefront). --}}
        <script>
            (function () {
                try {
                    if (!location.pathname.startsWith('/admin')) return;
                    var t = localStorage.getItem('mp-admin-theme');
                    if (t !== 'dark' && t !== 'light') {
                        t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                    }
                    document.documentElement.dataset.adminTheme = t;
                    document.documentElement.style.backgroundColor = t === 'dark' ? '#16161F' : '#F7F7FA';
                } catch (e) {}
            })();
        </script>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
