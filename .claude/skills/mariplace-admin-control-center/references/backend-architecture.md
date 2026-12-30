# Arquitectura backend — Admin

## 1. Estructura Laravel

```
app/
├── Domain/
│   ├── Catalog/
│   ├── Inventory/
│   ├── Orders/
│   ├── Customers/
│   ├── Promotions/
│   ├── Content/
│   ├── Billing/            ← nuevo, para el módulo de facturas (Invoice)
│   ├── Reports/
│   └── Identity/
│
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   └── Storefront/
│   ├── Requests/
│   │   ├── Admin/
│   │   └── Storefront/
│   └── Resources/
│       ├── Admin/
│       └── Storefront/
│
├── Policies/
└── Support/
```

No crear un `AdminController.php` gigante con funcionalidad no relacionada. Preferir controllers especializados: `AdminProductController · AdminInventoryController · AdminOrderController · AdminCustomerController · AdminPromotionController · AdminInvoiceController · AdminHomepageController`.

## 2. Rutas

```php
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        // rutas del admin
    });
```

```
/admin
/admin/products  /admin/products/create  /admin/products/{product}/edit
/admin/categories
/admin/inventory
/admin/orders
/admin/customers
/admin/promotions
/admin/invoices  /admin/invoices/{invoice}  /admin/invoices/{invoice}/edit   ← nuevo
/admin/content/homepage
/admin/reports
/admin/settings
```

## 3. Patrón de respuesta del controller

Preferir páginas Inertia delgadas:
```php
return Inertia::render('Admin/Products/Index', [
    'products' => $products,
    'filters' => $filters,
]);
```
Controllers delgados; la lógica de negocio vive en Actions/Queries/Services/objetos de dominio — nunca en Vue, nunca en controllers gigantes.

## 4. Reglas de query para listados

- Paginar siempre server-side.
- Validar el campo de orden contra una **whitelist** de columnas ordenables.
- Whitelist también de campos filtrables.
- Eager-load solo las relaciones necesarias, evitar N+1.
- Devolver solo los datos que la página realmente necesita.
- Nunca aceptar `orderBy`, columna, relación o fragmento SQL arbitrario desde el navegador.

## 5. Autorización

Toda acción del admin debe estar autorizada — usar Policies/Gates/Permissions/Roles (integra con la skill `laravel-permission-development` si está instalada).

Roles de ejemplo: `Super Admin · Administrator · Catalog Manager · Inventory Manager · Order Manager · Marketing Manager · Content Manager · Billing Manager · Analyst`.

No confiar solo en ocultar botones en Vue — el backend siempre aplica los permisos, independientemente de lo que el frontend muestre u oculte.

## 6. Seguridad

Nunca confiar desde el cliente: `precio · descuento · stock · permisos · identidad de usuario · totales de pedido · estado de pago · totales/estado de factura`.

Validar todos los requests del admin. Proteger operaciones sensibles con: autorización, validación, rate limiting donde aplique, audit logging (ver `dashboard.md#log-de-actividad`).

## 7. Performance

El admin debe seguir siendo responsivo con miles de productos/pedidos. Requerido: paginación server-side, queries indexadas, eager loading, búsqueda con debounce, estado de query en URL, lazy loading de gráficos pesados y de medios grandes, jobs en background para exportaciones/importaciones y reportes costosos.

Nunca cargar 10,000 productos en Vue solo para paginarlos visualmente.

## 8. Exportación/importación

Para datasets grandes: `CSV · XLSX`, con jobs en cola cuando corresponda.

UI: `Preparando exportación... Te notificaremos cuando el archivo esté listo.` Nunca bloquear el request HTTP para una exportación grande.
