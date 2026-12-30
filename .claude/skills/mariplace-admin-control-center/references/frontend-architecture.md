# Arquitectura frontend — Admin

## 1. Estructura de carpetas

```
resources/js/
├── Layouts/
│   ├── AdminLayout.vue
│   ├── StorefrontLayout.vue
│   └── AuthLayout.vue
│
├── Pages/
│   ├── Admin/
│   │   ├── Dashboard.vue
│   │   ├── Products/       (Index/Create/Edit/Show)
│   │   ├── Categories/
│   │   ├── Collections/
│   │   ├── Inventory/
│   │   ├── Orders/
│   │   ├── Customers/
│   │   ├── Promotions/
│   │   ├── Invoices/       (Index/Preview/Edit/Create) ← nuevo
│   │   ├── Content/
│   │   ├── Reports/
│   │   └── Settings/
│   └── Storefront/
│
├── Components/
│   ├── Admin/
│   │   ├── Navigation/   AdminSidebar, AdminSidebarNav, AdminSectionTabs, AdminTopbar, AdminSearchCommand, adminNavigation.js
│   │   ├── DataTable/    AdminTable, AdminTableToolbar, AdminFilterBar, AdminPagination
│   │   ├── Charts/       AdminChart
│   │   ├── Feedback/     AdminBadge, AdminEmptyState, AdminModal
│   │   ├── Forms/        AdminFormSection
│   │   └── common/       AdminCard, AdminPageHeader, AdminStatCard, AdminDescriptionList, AdminIcon
│   ├── Storefront/       (ver skill mariplace-storefront (pendiente de crear))
│   └── UI/               primitivas realmente compartidas
│
├── Composables/          useAdminTheme, useAdminNavigation, useDebounce  (no dentro de Components/)
│
├── Composables/
│   ├── admin/
│   ├── catalog/
│   └── shared/
│
└── Types/
    ├── admin/
    ├── catalog/
    └── shared/
```

Los componentes en `Components/UI` deben ser genuinamente genéricos (usables tanto en admin como storefront); todo lo específico del admin va en `Components/Admin/*`.

## 2. Sistema de componentes UI del admin

Construye estas primitivas reutilizables como base de toda la administración:

```
AdminPageHeader      AdminStatCard       AdminCard
AdminTable           AdminTableToolbar   AdminFilterBar
AdminPagination      AdminBadge          AdminDropdown
AdminModal           AdminDrawer         AdminEmptyState
AdminSkeleton        AdminConfirmDialog  AdminFormSection
AdminImageUploader   AdminSearchCommand
```

## 3. Estándar de encabezado de página

Toda página del admin debe tener un encabezado predecible:
```
Productos
Gestiona tu catálogo de productos

                            [Importar] [Exportar] [+ Agregar Producto]
```
Para páginas anidadas:
```
Productos / Editar
Editar información del producto
                                                              [Guardar]
```
No inventes un patrón de encabezado distinto en cada página — reutiliza `AdminPageHeader` con props (`title`, `subtitle`, `breadcrumbs`, `actions`).

## 4. Reglas Inertia

- Preferir datos servidos por Laravel/Inertia sobre fetch client-side.
- Usar Inertia partial reloads para filtros/paginación de listados en vez de recargar la página completa.
- El estado de filtros/orden vive en la URL (ver `tables-filters-states.md#arquitectura-de-query-state`), no solo en estado local del componente.

## 4b. Layout persistente y CSS (alineado con `.ai/rules/admin.md`)

- `AdminLayout.vue` es **layout persistente de Inertia**, asignado por defecto en `resources/js/app.js` con una rama propia: `if (name.startsWith('Admin/')) { module.default.layout ??= AdminLayout; }` — junto a la rama `Storefront/` ya existente. Las páginas NO envuelven su contenido en `<AdminLayout>`; empiezan directo con `<AdminPageHeader>` + cuerpo. Login del admin o vistas de impresión → `defineOptions({ layout: null })`.
- **Nada de `<style>` en los `.vue`.** El CSS custom del admin va en `resources/css/admin.css` (`@layer components` con `@apply`), importado en `resources/css/app.css` después de las hojas del storefront. Prefijo obligatorio de clase custom: **`mp-admin-`** (`mp-admin-shell`, `mp-admin-sidebar`). Los componentes reutilizables `.btn-admin-*` / `.badge-admin-*` / `.card-admin` viven en `resources/css/admin-components.css`.
- Color: siempre tokens `admin-*` (`bg-admin-primary`, `text-admin-text-secondary`, `border-admin-border`). Nunca los tokens del storefront (`bg-primary`, `text-muted`) ni hex arbitrario.

## 5. Antes de crear un componente

Busca si ya existe un equivalente en `Components/Admin/*` o `Components/UI/*`. No dupliques `AdminTable`, `AdminModal`, `AdminBadge`, etc. Solo crea uno nuevo si la responsabilidad es genuinamente distinta.
