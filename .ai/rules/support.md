---
paths:
  - 'app/Http/Middleware/AutorizarPermisoAdmin.php'
  - 'app/Http/Controllers/Admin/**'
  - 'routes/web.php'
  - 'app/Domain/Acceso/Support/CatalogoPermisos.php'
---

# Support

## Ruta nueva del panel: el permiso lo declara su CONTROLADOR
Cada controlador de `app/Http/Controllers/Admin` lleva `#[Middleware('permiso:{modulo}')]` (atributo nativo de Laravel 13, alias `permiso`). GET pide `{modulo}.ver`; lo que escribe y las acciones `create`/`edit` piden `{modulo}.gestionar`; un módulo de `MODULOS_SOLO_VER` pide siempre `.ver`; `permiso:modulo.accion` (con punto) pide ese permiso exacto y, en un método, se suma al de la clase. El grupo `admin` lleva `admin.permiso` (`ExigirPermisoDeclarado`): una ruta sin permiso declarado da 403 (sólo `admin.logout` exento). En `routes/web.php` nunca va `can:` ni `permiso:`; los CRUD básicos van con `Route::resource` (verbos `crear`/`editar`, `parameters()` explícitos porque la singularización inglesa rompe los nombres en español). `AutorizacionAdminTest` recorre todas las rutas `admin.*`. En tests de `Tests\Feature\Admin` se entra ya como super administrador (TestCase); fuera de esa carpeta usar `$this->actingAsAdmin()`. En controladores del panel usar `$request->user('admin')`, nunca `user()`.
