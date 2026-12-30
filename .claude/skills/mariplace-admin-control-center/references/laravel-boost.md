# Uso de Laravel Boost en el admin

Mismo principio que en `mariplace-storefront (pendiente de crear)`, aplicado al panel administrativo.

**Antes de escribir código Laravel/Inertia/Vue del admin, verifica contra el proyecto real usando las herramientas de Boost disponibles en el tool list**, en vez de adivinar versiones o nombres de métodos.

1. **Antes de tocar un modelo/migración del admin** (ej. `Invoice`, `InventoryMovement`, `AdminActivityLog`): consulta el esquema real de la base de datos — evita migraciones que dupliquen columnas ya existentes en el dominio compartido con el storefront (ej. `Product`, `Order`, `Customer` ya existen; el admin los **gestiona**, no los reimplementa).
2. **Antes de usar una API de Inertia/Vue/Laravel 13** para tablas, paginación o filtros: busca en la documentación versionada del proyecto para confirmar que el método existe en la versión instalada.
3. **Antes de crear una ruta `/admin/*` nueva**: revisa las rutas ya registradas para no duplicar nombres/paths, y para respetar el prefijo `admin.` ya usado.
4. **Antes de crear el módulo de facturas**: confirma si ya existe alguna tabla/relación relacionada con `Order` que debería reutilizarse en vez de duplicar datos de cliente/producto en `Invoice`.
5. **Para validar lógica de dominio** (cálculo de totales de factura, reglas de inventario, whitelist de columnas ordenables): ejecuta el código en un entorno interactivo del proyecto antes de asumir que funciona.
6. **Al depurar un bug reportado en el admin**: revisa el último error/log de la aplicación antes de especular sobre la causa.
7. **Antes de tocar autorización** (roles/permisos del admin): confirma el paquete de permisos real instalado (ej. Spatie Permission) y su configuración actual en vez de asumir nombres de método genéricos.

## Si Boost no aparece en el tool list de la sesión

No asumas que las herramientas existen igual que en una sesión anterior — revisa el tool list actual. Si no están disponibles, usa los métodos estándar (`php artisan route:list`, `php artisan tinker`, leer migraciones/`schema:dump`) para obtener la misma información antes de escribir código nuevo.
