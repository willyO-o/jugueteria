---
name: storefront-seo
description: Estructura y estándares de SEO técnico para toda la sección pública (storefront) de la tienda Mariplace — Laravel 13 + Vue 3 + Inertia + Tailwind. Cubre HTML semántico, jerarquía de encabezados, metadatos por página (title, description, canonical, Open Graph, Twitter Card), datos estructurados schema.org (Organization, WebSite, Product/Offer, BreadcrumbList, FAQPage), robots.txt, sitemap.xml, URLs limpias, noindex de páginas privadas/transaccionales, rendimiento y accesibilidad como factores de ranking. Usa esta skill SIEMPRE que se cree o edite cualquier página, layout o componente del storefront (home, PLP/catálogo, PDP/ficha, contenido, cuenta, carrito, checkout), cuando se definan rutas públicas, cuando se toque `resources/views/app.blade.php`, `HandleInertiaRequests`, o los componentes `SeoHead.vue` / `JsonLd.vue` / `structuredData.js`, y al revisar por qué una página no indexa bien. NO aplica al panel Admin (debe ir todo `noindex`).
---

# Storefront SEO — Mariplace

> **Qué resuelve:** que toda la sección pública tenga una estructura correcta para buscadores — HTML semántico, un solo `<h1>` por página, metadatos y canonical por ruta, datos estructurados, `robots.txt` + `sitemap.xml`, y `noindex` en lo que no debe indexarse — sin acoplar esa lógica a cada componente.

Complementa a `mariplace-storefront (pendiente de crear)` (diseño/arquitectura) y `bootstrap-tailwind-bridge` (estilos). Aquí sólo se habla de SEO técnico.

---

## 1. Regla de oro: los metadatos los arma el servidor

WhatsApp y Facebook no ejecutan JavaScript. Cada controlador público pasa `'seoMeta' => MetaPublica::para(titulo, descripcion, imagen, tipo, noindex)`; `app.blade.php` lo pinta en el HTML inicial y `<SeoHead />` (sin props) lo mantiene al navegar. Toda etiqueta de `app.blade.php` que también emita `SeoHead` lleva `inertia="clave"` igual a su `head-key`, o quedaría duplicada. Una página sin `seoMeta` sale con `noindex`.

El JSON-LD sigue generándose en el cliente (no hay SSR): Google lo ve, otros rastreadores no.

---

## 2. HTML semántico y jerarquía (obligatorio en cada página)

- **Un solo `<h1>` por página**, que describa la página (nombre del producto en PDP, "Catálogo" en PLP, título de la campaña o marca en el home). Nunca dos `<h1>`, nunca saltar de `<h1>` a `<h3>`.
- Landmarks: `<header>` (StoreHeader), `<nav aria-label="…">` para cada bloque de navegación, `<main>` (una sola por página, en `StorefrontLayout`), `<footer>` (StoreFooter), `<article>` para producto/contenido/pedido, `<section>` para bloques del home.
- Listas reales (`<ul>/<ol>`) para navegación, filtros, breadcrumbs y grillas.
- Imágenes: `alt` descriptivo en todo lo que comunica; `alt=""` + `aria-hidden` en lo decorativo (overlays). `loading="lazy"` below-the-fold; la imagen hero NO lazy (LCP).
- Enlaces con texto real (no "clic aquí"); `<Link>` de Inertia para navegación interna, `<a>` sólo para externos/anclas.
- Breadcrumbs visibles en PDP y PLP, y además como `BreadcrumbList` JSON-LD.

---

## 3. Metadatos por página — usar `SeoHead.vue`

Cada página pública renderiza `<SeoHead />` y su controlador pasa `seoMeta` (ver §1). Nunca `<meta>` sueltos en páginas. La descripción, única por página; se recorta a 157 caracteres.

El prop compartido **`seo`** (`HandleInertiaRequests::share`) trae `siteName`, `baseUrl`, `canonical`, `locale`. Los defaults estáticos (og:site_name, og:locale, theme-color, twitter:card) viven en `app.blade.php`.

### `noindex` obligatorio en:

- Todo el árbol `/cuenta/**` (lo hace `AccountLayout`)
- `/carrito`, `/checkout`, `/pedido/**`
- PLP con búsqueda o filtros aplicados (`/catalogo?q=…`, faceted) — `:noindex="Boolean(query)"`; el `/catalogo` limpio SÍ indexa
- Cualquier página del Admin

---

## 4. Datos estructurados — `JsonLd.vue` + `structuredData.js`

Los tres viven en `resources/js/Components/Storefront/Seo/` (`SeoHead.vue`, `JsonLd.vue`, `structuredData.js`). `structuredData.js` exporta constructores; se pasan a `<JsonLd :data="…" />` (acepta objeto o array).

| Página | Schema |
|---|---|
| Home | `organizationSchema(baseUrl)` + `websiteSchema(baseUrl)` (incluye `SearchAction` a `/catalogo?q=`) |
| PDP | `productSchema(product, baseUrl)` (Product + Offer: `priceCurrency: 'BOB'`, `price`, `availability`) + `breadcrumbSchema(product.breadcrumbs, baseUrl)` |
| PLP de categoría | `breadcrumbSchema(...)`; opcional `ItemList` de productos |
| FAQ | `faqSchema(faqItems)` |
| Contenido / colección | `breadcrumbSchema(...)` |

Reglas: precios y disponibilidad SIEMPRE desde datos del servidor (nunca calculados en el cliente). `price` como número sin separadores. No marcar `aggregateRating`/`review` hasta que existan reseñas reales.

---

## 5. URLs

- Limpias, en español, sin IDs: `/producto/{slug}`, `/catalogo`, `/contenido/{slug}`, `/cuenta/pedidos/{number}`.
- Estado de catálogo (filtros/orden/página) en **query params** (`?talla=M&color=negro&sort=precio_desc`), compartible y persistente; la ruta base es la canónica.
- Slugs estables: al cambiar un slug, redirección 301 desde el anterior (cuando exista la lógica de catálogo).
- `trailingSlash` no; una sola forma canónica por recurso.

---

## 6. robots.txt y sitemap.xml

- **`/robots.txt`** — ruta en `web.php` (NO archivo estático; se borró `public/robots.txt`). Bloquea `/cuenta`, `/carrito`, `/checkout`, `/pedido` y apunta al sitemap con URL absoluta desde `config('app.url')`.
- **`/sitemap.xml`** — `SitemapController` + `resources/views/sitemap.blade.php`. Incluye rutas estáticas indexables + fichas de producto `status = active`. Excluye cuenta/carrito/checkout y borradores. Cuando haya categorías/colecciones dinámicas, añadirlas. Si crece mucho, pasar a sitemap index.

---

## 7. Rendimiento y accesibilidad (son ranking)

- LCP: imagen hero con `fetchpriority="high"`, sin `loading="lazy"`; el resto lazy.
- Servir imágenes responsive (`<picture>` / `srcset` con `desktop`/`mobile`) y en formatos modernos cuando el pipeline de medios exista.
- `font-display: swap` (ya está en el `<link>` de fuentes).
- Evitar layout shift: `aspect-ratio` fijo en imágenes de producto y tiles (ya en `storefront.css`).
- Respetar `prefers-reduced-motion`; foco visible; contraste suficiente (ver `mariplace-storefront (pendiente de crear)`).
- No bloquear el render con JS de terceros; diferir analítica/chat.

---

## 8. Checklist al crear/editar una página del storefront

- [ ] Un `<h1>` único y descriptivo; encabezados sin saltos.
- [ ] Landmarks (`main`/`nav`/`header`/`footer`/`article`/`section`) y listas semánticas.
- [ ] `<SeoHead>` con `title` y `description` únicas; `type` correcto.
- [ ] `noindex` si es cuenta / carrito / checkout / búsqueda / admin.
- [ ] `<JsonLd>` con el/los schema(s) que correspondan; precio y stock del servidor.
- [ ] `alt` en imágenes con significado; `alt=""`+`aria-hidden` en decorativas; hero sin lazy.
- [ ] URL limpia y canónica; estado en query params.
- [ ] Si es un tipo de recurso nuevo indexable, añadirlo al `SitemapController`.
- [ ] Enlaces internos con `<Link>` y texto real.
- [ ] Recordar la Regla de oro (§1) antes de considerar el SEO "terminado".
