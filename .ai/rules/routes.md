---
paths:
  - 'routes/**'
---

# Routes

## Toda ruta pública que escribe lleva un limitador con nombre de LimitesDeSolicitudes
Los POST públicos (hoy el registro) usan `throttle:{nombre}` con limitadores definidos SOLO en `App\Support\LimitesDeSolicitudes` (registrados en `AppServiceProvider`). Por IP, holgado (CGNAT de las operadoras móviles en Bolivia); el límite fuerte va por el recurso atacado (la cuenta, la publicación); ojo: el limitador corre antes del route model binding. En formularios Inertia la `->response()` vuelve atrás con el aviso que esa pantalla ya muestra (`withErrors` del campo o `flash.error`, mensaje de `mensajeDeEspera()`), nunca la página 429.
