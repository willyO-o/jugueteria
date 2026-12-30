<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Limitadores con nombre de los formularios públicos, para `throttle:{nombre}` en las rutas. Se registran desde
 * `AppServiceProvider::boot()`.
 *
 * Criterios:
 * - **Por IP, holgado**: en Bolivia las operadoras móviles comparten una IP entre muchos clientes (CGNAT), así que el
 *   límite por IP sólo frena ráfagas; el límite fuerte va por el RECURSO atacado (la publicación, la cuenta…).
 * - **Aviso en el formulario, nunca la página 429**: el límite vuelve atrás con {@see self::mensajeDeEspera()}.
 * - Cada límite de un mismo limitador lleva un prefijo propio en `by()` (si no, comparten contador).
 */
class LimitesDeSolicitudes
{
    public static function definir(): void
    {
        RateLimiter::for('registro', function (Request $request): array {
            $volver = fn (Request $request, array $cabeceras) => back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['email' => self::mensajeDeEspera(self::segundos($cabeceras))]);

            return [
                Limit::perMinute(10)->by('minuto:'.$request->ip())->response($volver),
                Limit::perHour(60)->by('hora:'.$request->ip())->response($volver),
            ];
        });

        RateLimiter::for('carrito', fn (Request $request) => Limit::perMinute(120)->by('carrito:'.$request->ip())
            ->response(fn (Request $request, array $cabeceras) => back()->with('error', self::mensajeDeEspera(self::segundos($cabeceras)))));

        // Fuerte por celular: evita llenar el panel de pedidos falsos a nombre del mismo número.
        RateLimiter::for('pedido', function (Request $request): array {
            $volver = fn (Request $request, array $cabeceras) => back()->withInput()->with('error', self::mensajeDeEspera(self::segundos($cabeceras)));

            return [
                Limit::perMinute(10)->by('minuto:'.$request->ip())->response($volver),
                Limit::perHour(60)->by('hora:'.$request->ip())->response($volver),
                Limit::perHour(8)->by('celular:'.Celular::normalizar((string) $request->input('telefono')))->response($volver),
            ];
        });
    }

    /** Aviso de espera de todos los límites públicos. */
    public static function mensajeDeEspera(int $segundos): string
    {
        $minutos = max(1, (int) ceil($segundos / 60));

        return 'Hiciste demasiados intentos. Por seguridad, espera '.$minutos.' '.($minutos === 1 ? 'minuto' : 'minutos')
            .' e inténtalo de nuevo.';
    }

    /** @param  array<string, mixed>  $cabeceras */
    private static function segundos(array $cabeceras): int
    {
        return (int) ($cabeceras['Retry-After'] ?? 60);
    }
}
