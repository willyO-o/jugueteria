---
paths:
  - 'database/migrations/**'
  - 'database/factories/**'
  - 'database/seeders/**'
  - 'app/Domain/**/Models/**'
  - 'app/Domain/**/Enums/**'
  - 'app/Domain/**/Queries/**'
  - 'app/Http/Controllers/**'
---

# Base de datos y consultas

Fuente de verdad completa: skill **`convenciones-base-datos`** (actívala antes de crear/tocar migraciones, modelos, factories, seeders o casts). Resumen operativo:

## Nombres — español, singular
- Tablas y modelos en **español, singular** (`empresa` / `Empresa`, `publicacion` / `Publicacion`). El modelo **sí declara `protected $table`** (Laravel pluraliza: `Empresa` → `empresas`).
- Columnas en **español, singular, minúscula, snake_case**. FK = `{tabla}_id`. Pivote = `a_b` (singulares, alfabético).
- **Exentas** (no traducir): `id`, `created_at`, `updated_at`, `deleted_at`, `remember_token`, `email_verified_at`, y las tablas nativas de Laravel/paquetes (`users`, `sessions`, `cache*`, `jobs*`, `*_tokens`, y las de spatie/permission).
- **Nada nuevo en inglés.**

## Valores literales
- `estado` → **MAYÚSCULA** (`ACTIVO`, `INACTIVO`, `BORRADOR`, `PUBLICADO`, `PENDIENTE`, `PAGADO`, `ANULADO`).
- `tipo` / discriminadores → **minúscula snake_case** (`imagen`, `video`, `efectivo`, `qr_estatico`).
- En la migración: `string` + `->default(...)` + comentario inline. Nunca `enum()` de MySQL.

## Enums PHP
`app/Domain/{Contexto}/Enums/`. Clave `TitleCase`, `value` = el literal de la BD, método `etiqueta()` en español. Casteados en el modelo.

## Dinero
**`decimal(10, 2)`** para todo monto en BOB, ej. `Bs 189,90` → `189.90`. Nunca `float`/`double` ni enteros de centavos. Nombre = el concepto (`precio`, `precio_oferta`, `total`, `costo_envio_defecto`). Cast `decimal:2` en el modelo; operar con `bcmath`, no float. El formateo (`Bs 1.234,56`) va en el Resource/helper. Porcentajes de impuesto (IVA 13, IT 3) también `decimal(5,2)`.

## Contexto Bolivia
Ver skill `facturacion-siat-bolivia`. Moneda BOB · IVA 13 % + IT 3 % · impuestos normalmente incluidos en el precio · NIT/CI · SIAT (sin integrar, esquema preparado con campos nullable).

## Consultas: el trabajo lo hace la BD, no PHP
Filtrar / ordenar / agrupar / contar / sumar / paginar → en la base de datos (query builder, Eloquent, o SQL cuando convenga). **Nunca** cargar colecciones a memoria para procesarlas (`Model::all()->filter()/->sum()/->groupBy()`, `->get()->count()`, paginar en el cliente). Paginación **server-side siempre**; `select()` sólo lo necesario; eager load explícito (N+1 = 0); `chunkById`/`lazy` en procesos masivos; whitelist de columnas ordenables/filtrables desde el request; índice nuevo por cada filtro/orden frecuente; SQL crudo parametrizado cuando el builder no da. Detalle y excepciones en `domain.md#consultas`.

## No usar WithoutModelEvents en DatabaseSeeder
`DatabaseSeeder` (y cualquier seeder que corra `RolesYPermisosSeeder`, directo o vía `$this->call()`) NUNCA debe usar el trait `WithoutModelEvents`: suprime TODOS los eventos de modelo durante todo `run()`, incluidos los sub-seeders llamados con `$this->call()`. Spatie Permission depende del evento `saved` de `Permission`/`Role` para invalidar su caché al crear uno; con los eventos suprimidos, `Role::syncPermissions()` no encuentra el permiso recién creado y lanza `PermissionDoesNotExist` aunque la fila ya exista en la tabla. Pasó desapercibido porque ningún test corría el `DatabaseSeeder` completo (`$this->seed()` sin argumento) — ver `tests/Feature/DatabaseSeederTest.php`, que lo cubre. Si algún seeder necesita saltar eventos por rendimiento, envuelve sólo esa sentencia puntual en `Model::withoutEvents(fn () => ...)`, nunca el `run()` completo cuando dentro se toquen permisos/roles.

## selectRaw() se SUMA al select() anterior, no lo reemplaza — trampa real en MariaDB, invisible en SQLite
Un método `resumen()`/agregado que reutiliza un builder compartido (`filtrada()`, `builder()`, `conFiltros()`) y le encadena `->selectRaw('count(*) as..., sum(...) as...')` termina con ESE `selectRaw` sumado a cualquier `select()` explícito que el builder ya tuviera (p. ej. `select('tabla.*')` para desambiguar un `id` después de un JOIN) — `selectRaw()`/`addSelect()` siempre AGREGAN columnas, nunca reemplazan.

El resultado (columnas sin agregar + funciones de agregación, sin `GROUP BY`) es válido en SQLite (que lo tolera en silencio, eligiendo cualquier fila) pero **ilegal en MariaDB/MySQL real** (`ONLY_FULL_GROUP_BY`): `SQLSTATE[42000]: ... Mixing of GROUP columns with no GROUP columns is illegal`. Como los tests corren en SQLite (`phpunit.xml`), este bug es 100% invisible ahí — sólo aparece contra la base real. Caso real en tienda-ropa: `ExistenciaQuery::resumen()` (bitácora 27-09), que heredaba `select('producto_variante.*')` de `filtrada()` (necesario ahí para el listado, por el JOIN con `producto`) y lo arrastraba a un `resumen()` que sólo quería 3 agregados.

Regla: si un método construye una fila puramente agregada reutilizando un builder que en OTRO uso tiene un `select()`/`select('tabla.*')` explícito, hay que REEMPLAZAR las columnas, no agregarles: `->select(DB::raw('count(*) as x, sum(...) as y'))` (el `select()` plano SÍ reemplaza), nunca `->selectRaw(...)` a secas sobre ese builder.

## MariaDB ONLY_FULL_GROUP_BY: nada de EXISTS correlacionado dentro de un agregado
`sum(case when exists (select … where x.id = tabla.id) …)` con `group by` pasa en SQLite (tests) pero MariaDB 11.7 lo rechaza con 1055 «isn't in GROUP BY». Usar `leftJoinSub()` a una subconsulta `distinct` y `sum(case when sub.col is not null …)`. Toda consulta agregada nueva: probarla también contra la base MariaDB local (tinker), no sólo con la suite.
