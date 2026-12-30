<?php

use App\Http\Controllers\Admin\AdministradorController as AdminAdministradorController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\NotificacionController as AdminNotificacionController;
use App\Http\Controllers\Admin\RolController as AdminRolController;
use App\Http\Controllers\Admin\SesionController as AdminSesionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Storefront\HomeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Parte pública
|--------------------------------------------------------------------------
*/

Route::name('storefront.')->group(function () {
    Route::get('/', HomeController::class)->name('home');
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
