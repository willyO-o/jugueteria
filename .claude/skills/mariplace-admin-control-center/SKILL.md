---
name: mariplace-admin-control-center
description: Diseño de producto, arquitectura frontend/backend y estándares de implementación para el panel administrativo ("Control Center") de la tienda Mariplace — Laravel 13 + Vue 3 + Inertia + Tailwind CSS + Laravel Boost. Usa esta skill SIEMPRE que se trabaje en cualquier pantalla, componente, ruta, modelo o feature del panel privado (dashboard, catálogo/productos, variantes, inventario, pedidos, clientes, promociones, CMS del homepage, media library, facturas/invoice, reportes, usuarios y roles, configuración de tienda), aunque el usuario no mencione explícitamente "admin" — por ejemplo al pedir "crea el listado de pedidos", "hazme el dashboard", "arma el detalle de producto en el admin", "genera la factura del pedido", o cualquier pantalla que use datos operativos internos en vez de contenido de cara al cliente. NO aplica al storefront público (ver skill mariplace-storefront (pendiente de crear) para eso).
---

# Mariplace Admin Control Center

> **Qué es esto:** sistema de diseño, arquitectura y estándares de implementación para la **aplicación de administración privada** de la tienda Mariplace — el mismo producto que `mariplace-storefront (pendiente de crear)` (storefront), pero un sistema visual y de código **deliberadamente distinto**.
>
> **Referencia UX:** capturas de un panel tipo Vuexy (dashboard e-commerce, dashboard de academia, configuración de tienda, listado de producto, detalle de pedido, modal, factura) en `assets/reference-screenshots/`, más la plantilla en vivo [Vuexy — app-invoice-list](https://demos.pixinvent.com/vuexy-html-admin-template/html/vertical-menu-template/app-invoice-list.html) para el módulo de facturación. Estas referencias guían **densidad de información, jerarquía de navegación, tablas, filtros y composición del dashboard** — **no se copian pixel a pixel** ni se reutilizan textos/marca/código propietario de Vuexy o Pixinvent.

---

## 1. Principio central: dos sistemas de diseño, un solo producto

```
STOREFRONT (mariplace-storefront (pendiente de crear))      ADMIN (esta skill)
Editorial · Moda · Fotografía            Operacional · Datos · Denso
Blanco / Negro                           Índigo/Violeta + Slate sobre blanco
```

Nunca fuerces el header/footer/hero del storefront dentro del admin, ni al revés. Comparten producto y backend, pero **layouts base separados** (`AdminLayout.vue` vs `StorefrontLayout.vue`), y **tokens de color separados** (`--admin-*` vs `--color-*` de `bootstrap-tailwind-bridge`).

El admin **no** debe verse como:
```
El storefront de moda · Un template Bootstrap genérico · Un ERP anticuado
Un SaaS colorido · Un clon exacto de Vuexy
```

---

## 2. Cómo usar esta skill (progressive disclosure)

Índice — carga solo la referencia relevante a la tarea actual:

| Referencia | Cuándo leerla |
|---|---|
| `references/design-tokens.md` | Antes de tocar color, tipografía, botones, spacing, radios, iconografía. |
| `references/layout-navigation.md` | Antes de construir `AdminLayout`, sidebar, topbar, o revisar responsive/accesibilidad del shell. |
| `references/dashboard.md` | Antes de construir el dashboard, KPIs, gráficos, filtros de fecha, notificaciones o el buscador tipo command palette. |
| `references/catalog-inventory.md` | Antes de tocar productos, variantes o inventario. |
| `references/orders-customers-promotions.md` | Antes de tocar pedidos, clientes o promociones/cupones. |
| `references/cms-media-invoice.md` | Antes de tocar el CMS del homepage, media library, o el **módulo de facturas** (nuevo, ver referencia de Vuexy invoice-list). |
| `references/tables-filters-states.md` | Antes de construir cualquier tabla, filtro, estado vacío/carga/error, modal o drawer. |
| `references/frontend-architecture.md` | Antes de crear páginas/componentes Vue del admin o decidir dónde va algo. |
| `references/backend-architecture.md` | Antes de crear modelos, controllers, rutas o autorización del admin. |
| `references/laravel-boost.md` | Antes de escribir código Laravel/Inertia/Vue del admin — cómo usar Boost MCP para no adivinar. |
| `references/qa-checklist.md` | Al terminar cualquier feature del admin, antes de darla por completa. |

---

## 3. Relación con las otras skills del proyecto

- **`mariplace-storefront (pendiente de crear)`**: fuente de verdad del storefront público. El admin **gestiona** los mismos datos (productos, homepage CMS, pedidos) pero con su propio layout.
- **`bootstrap-tailwind-bridge`**: el admin puede reutilizar el **mecanismo** de grid (`row`/`col-md-*`) de esa skill para layouts de formularios/paneles, pero registra su **propia** paleta semántica (`--admin-primary`, `--admin-success`, etc. — ver `design-tokens.md`) en vez de la paleta `primary/secondary/...` del storefront. No mezcles ambos sets de tokens de color en un mismo componente.
- **`laravel-permission-development`** (si está instalada): úsala para roles/permisos del admin (ver `backend-architecture.md#autorización`).

---

## 4. Reglas de oro

1. El admin nunca reutiliza el lenguaje visual del storefront como UI principal.
2. Superficies blancas/casi-blancas, acento índigo/violeta restringido a interacción — nunca satures la UI de morado.
3. `Pages/Admin/*`, `Controllers/Admin/*`, `Requests/Admin/*` — nunca mezclados con `Storefront`.
4. Ninguna regla de negocio en templates Vue; ninguna autorización solo-en-frontend.
5. Paginación server-side siempre — nunca cargar miles de registros al cliente para paginar visualmente.
6. Filtros/orden/página persisten en la URL (query params), siempre compartibles y con soporte de back/forward.
7. Antes de crear un componente (`AdminTable`, `AdminModal`, etc.), búscalo — no dupliques primitivas de UI.
8. Antes de escribir código Laravel, consulta Laravel Boost (`references/laravel-boost.md`).
9. Antes de dar una feature por terminada, corre `references/qa-checklist.md`.

---

## 5. Orden de implementación recomendado

```
1. AdminLayout · Sidebar · Topbar
2. Tokens UI (colores/tipografía admin)
3. Botones / Inputs / Cards / Badges
4. Tablas / Paginación / Filtros
5. Dashboard
6. Listado y ficha de Producto
7. Variantes · Inventario
8. Pedidos
9. Clientes
10. Promociones
11. CMS / Homepage
12. Media Library
13. Facturas (Invoice)
14. Reportes
15. Usuarios / Roles / Permisos
16. Log de actividad
17. QA responsive / accesibilidad / performance
```
