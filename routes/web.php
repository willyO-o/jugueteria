<?php

use App\Http\Controllers\Admin\AdministradorController as AdminAdministradorController;
use App\Http\Controllers\Admin\CategoriaController as AdminCategoriaController;
use App\Http\Controllers\Admin\ClienteController as AdminClienteController;
use App\Http\Controllers\Admin\CompraController as AdminCompraController;
use App\Http\Controllers\Admin\ConfiguracionController as AdminConfiguracionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InventarioController as AdminInventarioController;
use App\Http\Controllers\Admin\MarcaController as AdminMarcaController;
use App\Http\Controllers\Admin\NotificacionController as AdminNotificacionController;
use App\Http\Controllers\Admin\PedidoController as AdminPedidoController;
use App\Http\Controllers\Admin\ProductoController as AdminProductoController;
use App\Http\Controllers\Admin\ProveedorController as AdminProveedorController;
use App\Http\Controllers\Admin\RolController as AdminRolController;
use App\Http\Controllers\Admin\SesionController as AdminSesionController;
use App\Http\Controllers\Admin\VentaController as AdminVentaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Storefront\CarritoController;
use App\Http\Controllers\Storefront\CatalogoController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\PedidoController;
use App\Http\Controllers\Storefront\SitemapController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Parte pública
|--------------------------------------------------------------------------
*/

Route::name('storefront.')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo');
    Route::get('/categoria/{categoria}', [CatalogoController::class, 'categoria'])->name('categoria');
    Route::get('/producto/{producto}', [CatalogoController::class, 'producto'])->name('producto');

    Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito');
    Route::post('/carrito', [CarritoController::class, 'agregar'])->middleware('throttle:carrito')->name('carrito.agregar');
    Route::put('/carrito/{producto}', [CarritoController::class, 'actualizar'])->whereNumber('producto')->middleware('throttle:carrito')->name('carrito.actualizar');

    Route::post('/pedido', [PedidoController::class, 'store'])->middleware('throttle:pedido')->name('pedido.crear');
    Route::get('/pedido/{token}', [PedidoController::class, 'show'])->whereUuid('token')->name('pedido');

    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
});

/*
|--------------------------------------------------------------------------
| Panel administrativo (guard `admin`)
|--------------------------------------------------------------------------
| El permiso de cada pantalla lo declara su CONTROLADOR con #[Middleware('permiso:{modulo}')], nunca esta lista
| (ver `.ai/rules/support.md`).
*/

Route::prefix('admin')->name('admin.')->middleware('guest:admin')->group(function () {
    Route::get('/login', [AdminSesionController::class, 'create'])->name('login');
    Route::post('/login', [AdminSesionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'admin.permiso'])->group(function () {
    Route::post('/logout', [AdminSesionController::class, 'destroy'])->name('logout');

    // Campanita: notificaciones internas de cada usuario del panel.
    Route::post('/notificaciones/leer-todas', [AdminNotificacionController::class, 'leerTodas'])->name('notificaciones.leer-todas');
    Route::post('/notificaciones/{notificacion}', [AdminNotificacionController::class, 'abrir'])->whereUuid('notificacion')->name('notificaciones.abrir');

    Route::get('/', AdminDashboardController::class)->name('dashboard');

    // Ventas
    Route::controller(AdminPedidoController::class)->prefix('pedidos')->name('pedidos.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{pedido}', 'show')->name('show');
        Route::get('/{pedido}/editar', 'edit')->name('edit');
        Route::put('/{pedido}', 'update')->name('update');
        Route::post('/{pedido}/confirmar', 'confirmar')->name('confirmar');
        Route::put('/{pedido}/estado', 'avanzar')->name('avanzar');
        Route::post('/{pedido}/cancelar', 'cancelar')->name('cancelar');
        Route::post('/{pedido}/pagos', 'pagar')->name('pagar');
        Route::delete('/{pedido}/pagos/{pago}', 'anularPago')->withoutScopedBindings()->whereNumber('pago')->name('anular-pago');
    });
    Route::get('/ventas/productos', [AdminVentaController::class, 'productos'])->name('ventas.productos');
    Route::resource('ventas', AdminVentaController::class)->only(['index', 'create', 'store']);
    Route::resource('clientes', AdminClienteController::class)->only(['index', 'store', 'update'])->parameters(['clientes' => 'cliente']);

    // Catálogo
    Route::resource('productos', AdminProductoController::class)->except('show')->parameters(['productos' => 'producto']);
    Route::resource('categorias', AdminCategoriaController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['categorias' => 'categoria']);
    Route::resource('marcas', AdminMarcaController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['marcas' => 'marca']);

    // Almacén
    Route::get('/inventario', [AdminInventarioController::class, 'index'])->name('inventario.index');
    Route::get('/inventario/movimientos', [AdminInventarioController::class, 'movimientos'])->name('inventario.movimientos');
    Route::post('/inventario/{producto}/ajustar', [AdminInventarioController::class, 'ajustar'])->name('inventario.ajustar');
    Route::get('/compras/productos', [AdminCompraController::class, 'productos'])->name('compras.productos');
    Route::resource('compras', AdminCompraController::class)->except('destroy')->parameters(['compras' => 'compra'])->whereNumber('compra');
    Route::post('/compras/{compra}/recibir', [AdminCompraController::class, 'recibir'])->name('compras.recibir');
    Route::post('/compras/{compra}/anular', [AdminCompraController::class, 'anular'])->name('compras.anular');
    Route::resource('proveedores', AdminProveedorController::class)->only(['index', 'store', 'update'])->parameters(['proveedores' => 'proveedor']);

    // Datos de la tienda
    Route::get('/configuracion', [AdminConfiguracionController::class, 'edit'])->name('configuracion.edit');
    Route::put('/configuracion', [AdminConfiguracionController::class, 'update'])->name('configuracion.update');

    // Personal del panel — modal único de alta/edición; un usuario puede tener varios roles.
    Route::resource('administradores', AdminAdministradorController::class)
        ->only(['index', 'store', 'update'])
        ->parameters(['administradores' => 'administrador']);
    Route::put('/administradores/{administrador}/estado', [AdminAdministradorController::class, 'toggle'])->name('administradores.toggle');

    // Roles y permisos: roles dinámicos además de los base.
    Route::resource('roles', AdminRolController::class)
        ->except(['show'])
        ->parameters(['roles' => 'rol'])
        ->whereNumber('rol');
    Route::post('/roles/{rol}/restablecer', [AdminRolController::class, 'restablecer'])->whereNumber('rol')->name('roles.restablecer');
});

/*
|--------------------------------------------------------------------------
| Cuenta (Breeze)
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', fn () => Inertia::render('Dashboard'))->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
