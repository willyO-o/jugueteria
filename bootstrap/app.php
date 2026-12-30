<?php

use App\Http\Middleware\AutorizarPermisoAdmin;
use App\Http\Middleware\CerrarSesionDeCuentaInactiva;
use App\Http\Middleware\ExigirPermisoDeclarado;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\ReglaDeNegocioException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            CerrarSesionDeCuentaInactiva::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Permisos del panel: cada controlador declara su módulo con #[Middleware('permiso:{modulo}')]
        // (AutorizarPermisoAdmin) y el grupo `admin` exige que lo declare (ExigirPermisoDeclarado, cierre por defecto).
        $middleware->alias([
            AutorizarPermisoAdmin::ALIAS => AutorizarPermisoAdmin::class,
            'admin.permiso' => ExigirPermisoDeclarado::class,
        ]);

        // Dos áreas con sesión propia: el panel (guard `admin`) y la parte pública (guard `web`).
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.dashboard')
            : route('dashboard'));
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Regla de negocio incumplida (sin stock, documento anulado…): vuelve atrás con el aviso, sin ensuciar el log.
        $exceptions->dontReport(ReglaDeNegocioException::class);
        $exceptions->render(fn (ReglaDeNegocioException $excepcion, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $excepcion->getMessage()], 422)
            : back()->withInput()->with('error', $excepcion->getMessage()));
    })->create();
