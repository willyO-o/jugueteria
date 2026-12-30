---
paths:
  - 'app/**'
---

# App

## Destino: hosting compartido (sin Redis, sin procesos permanentes)
Se despliega en hosting compartido (Hostinger/HostGator). No usar Redis, Horizon, Octane, Reverb ni `queue:work` como daemon; colas y caché con driver `database`, jobs procesados por cron (`schedule:run` → `queue:work --stop-when-empty`). El trabajo proporcional a los datos va a SQL indexado y acotado (skill `convenciones-base-datos` §9.1), no a bucles PHP; la BD también es compartida, así que nada de consultas sin índice ni sin límite en rutas web. No procesar imágenes/video pesados en PHP: optimizar antes de subir. Contexto: `docs/CONTEXTO-NEGOCIO.md#9`.

## Lecturas resueltas en SQL y escrituras multi-tabla siempre en transacción
Prioridad nº1 de rendimiento: las LECTURAS se optimizan antes que nada. Armar estructuras/listados/totales con `with()` (select acotado), `withCount`/`withSum`, subconsultas (`addSelect`, `whereIn(subquery)`, `whereExists`), `selectRaw` con agregados condicionales y `toBase()` para escalares; NO iterar en PHP para filtrar, agrupar, sumar, contar ni buscar en colecciones (`->get()->filter/sum/groupBy/firstWhere` sobre datos que pueden crecer). Una consulta por dato, N+1 = 0, siempre paginado/acotado y con índice. Recorrer en PHP sólo relaciones ya cargadas y pequeñas (líneas de un documento). Toda ESCRITURA que toque más de una tabla (o más de una fila que deban ir juntas: documento + líneas + inventario + dinero) va dentro de `DB::transaction()` en la Action, bloqueando con `lockForUpdate()` y revalidando el estado dentro. Una Action nunca deja un documento a medias. Al tocar código viejo, no romper su comportamiento: cambia la consulta, no el resultado, y respáldalo con test.

## Guardia de N+1 en tests y helpers de lectura (FiltroDeFechas, Reordenador)
`AppServiceProvider` activa `Model::preventLazyLoading()` fuera de producción: en los TESTS una relación cargada en diferido lanza `LazyLoadingViolationException` (un N+1 nuevo rompe la suite), en desarrollo sólo escribe un warning en el log y en producción está apagada. Al armar un listado/Resource, cárgala con `with()` (select acotado) o, si el Resource lee `$this->relacion?->x` de una FK que puede ser nula, guarda con `$this->relacion_id !== null ? … : null` (así una FK nula no dispara consulta). Filtros de fecha de un listado: `App\Support\FiltroDeFechas::inicio()/fin()` (rango `>=`/`<=` sobre la columna, nunca `whereDate`/`DATE()`, que pierden el índice; una fecha inventada se ignora). Reordenar filas (`orden`): `App\Support\Reordenador::aplicar($alcance, $ids)` (una lectura + un `UPDATE … CASE` en transacción; ids ajenos se ignoran), no un `update` por fila. Toda Action que escriba en varias tablas o filas que deban ir juntas usa `DB::transaction` (también las que hoy se llaman dentro de otra: anidan sin costo).

## Nunca cachear instancias Eloquent (config/cache.php: serializable_classes=false)
Este proyecto tiene `cache.serializable_classes = false` (protección contra inyección de objetos). Con esa opción, el driver `database` (el real, `.env`) degrada CUALQUIER objeto a `__PHP_Incomplete_Class` al deserializar — en silencio, sin lanzar al guardar. El error sólo aparece después, como `TypeError` al leerlo con un tipo declarado (`Return value must be of type X, __PHP_Incomplete_Class returned`).

Invisible en toda la suite de tests: `phpunit.xml` usa `CACHE_STORE=array`, que nunca serializa nada.

Regla: `Cache::remember()`/`Cache::put()` sólo con arrays planos (ids, strings, escalares) — nunca un modelo Eloquent ni una Collection de modelos. Si hace falta cachear datos de un modelo, extraer sólo los campos usados a un array antes de cachear.

Para probar esto de verdad, un test debe forzar `config(['cache.default' => 'database'])` — el driver `array` no lo detecta.
