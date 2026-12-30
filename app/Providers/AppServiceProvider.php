<?php

namespace App\Providers;

use App\Domain\Acceso\Models\Administrador;
use App\Domain\Acceso\Support\CatalogoPermisos;
use App\Domain\Catalogo\Services\ArbolCategorias;
use App\Domain\Tienda\Models\Empresa;
use App\Domain\Tienda\Services\Carrito;
use App\Support\LimitesDeSolicitudes;
use App\Support\MetaPublica;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Uno por petición: ambos guardan en memoria lo que ya leyeron.
        $this->app->scoped(ArbolCategorias::class);
        $this->app->scoped(Carrito::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Guardia contra N+1 (`.ai/rules/app.md`): en los TESTS una carga diferida lanza la excepción, en desarrollo
        // sólo se anota en el log y en producción está apagada.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $modelo, string $relacion): void {
            if ($this->app->runningUnitTests()) {
                throw new LazyLoadingViolationException($modelo, $relacion);
            }

            Log::warning('Carga diferida (posible N+1): '.class_basename($modelo)."::{$relacion}");
        });

        // El super administrador pasa cualquier chequeo de permiso. Devolver `null` (no `false`)
        // deja que los demás usuarios sigan con la comprobación normal.
        Gate::before(fn ($usuario) => $usuario instanceof Administrador && $usuario->hasRole(CatalogoPermisos::ROL_SUPER)
            ? true
            : null);

        LimitesDeSolicitudes::definir();

        // `Route::resource` en español, como el resto de URLs del panel: /roles/crear, /roles/{rol}/editar.
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);

        // Favicon y verificación de Google en el <head> del blade raíz (primer paint, sin depender de JS).
        // La verificación sólo va en la parte pública: el panel no la expone.
        View::composer('app', function ($view): void {
            $empresa = Empresa::actual();

            $view->with([
                'nombreMarca' => $empresa->nombre_comercial ?: config('app.name'),
                // Sin `seoMeta` (panel y cuentas) no se indexa.
                'seoMeta' => $view->getData()['page']['props']['seoMeta'] ?? MetaPublica::para($empresa->nombre_comercial ?: config('app.name'), noindex: true),
                'faviconUrl' => $empresa->favicon_url ?? '/favicon.ico',
                'verificacionGoogle' => request()->is('admin', 'admin/*') ? null : $empresa->verificacion_google,
            ]);
        });
    }
}
