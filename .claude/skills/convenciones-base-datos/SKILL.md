---
name: convenciones-base-datos
description: Convenciones OBLIGATORIAS de base de datos, persistencia y consultas para este proyecto (marketplace de juguetes Mariplace, contexto Bolivia) — nombres de tablas/columnas en español, formato de valores de estado y tipo, claves foráneas, tablas pivote, enums PHP, almacenamiento de dinero en decimal(10,2), qué tablas quedan exentas por ser nativas de Laravel, y la regla de que el filtrado/orden/agregación/paginación se hace EN la base de datos (query builder o SQL), no cargando colecciones a memoria. Usa esta skill SIEMPRE antes de crear o modificar una migración, un modelo Eloquent, una factory, un seeder, un cast o un objeto Query — antes de nombrar cualquier columna, índice o relación — y antes de escribir cualquier consulta o lógica de listado en un controlador. Aplica a `database/**`, `app/Domain/**/{Models,Enums,Queries}/**` y `app/Http/Controllers/**`. NO aplica a las tablas nativas de Laravel/paquetes (users, cache, jobs, sessions, password_reset_tokens, personal_access_tokens, *_permissions de spatie).
---

# Convenciones de base de datos — Mariplace (Bolivia)

> Reglas **firmes**. Cualquier tabla, columna o relación nueva las cumple.
> **Nada se crea en inglés.**

---

## 1. Idioma y forma

| Elemento | Regla | Ejemplo |
|---|---|---|
| Nombre de tabla | **español, singular, snake_case** | `empresa`, `sucursal`, `metodo_pago`, `seccion_home` |
| Nombre de modelo | **español, singular, PascalCase** | `Empresa`, `Sucursal`, `MetodoPago`, `SeccionHome` |
| `$table` en el modelo | **obligatorio** — Laravel pluraliza (`Empresa` → `empresas`), hay que fijarlo: `protected $table = 'empresa';` | — |
| Columna | **español, singular, minúscula, snake_case** | `nombre_comercial`, `razon_social`, `correo_contacto`, `precio_incluye_impuesto` |
| Clave foránea | `{tabla_singular}_id` | `sucursal_id`, `departamento_id`, `producto_variante_id` |
| Tabla pivote | los dos singulares en orden **alfabético**, unidos por `_` | `categoria_producto`, `banner_sucursal` |
| Índice / unique | nombre por defecto de Laravel (no forzar) | — |
| Booleano | adjetivo directo o prefijo `es_` / `tiene_` / `permite_` | `activo`, `es_punto_venta`, `maneja_stock`, `precio_incluye_impuesto` |

**Excepción — nombres nativos que NO se traducen** (son de Laravel/paquetes o del ORM):
`created_at`, `updated_at`, `deleted_at`, `id`, `remember_token`, `email_verified_at`,
y las tablas `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`,
`jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, y las de
spatie/laravel-permission (`roles`, `permissions`, `model_has_roles`, …).

---

## 2. Valores literales de `estado` y `tipo`

Muchas tablas tienen una columna de máquina de estados y/o una de discriminador.

- **`estado`** → valores en **MAYÚSCULA**, palabra o snake_case en mayúscula:
  `ACTIVO`, `INACTIVO`, `BORRADOR`, `PUBLICADO`, `ARCHIVADO`, `PENDIENTE`, `PAGADO`,
  `ANULADO`, `PARCIALMENTE_PAGADO`.
- **`tipo`** (y discriminadores similares: `canal`, `origen`, `metodo`) → valores en
  **minúscula snake_case**: `tienda`, `almacen`, `transferencia_bancaria`,
  `qr_estatico`, `qr_en_linea`, `efectivo`, `gift_card`, `vale`, `tarjeta`, `imagen`,
  `video`.

En la migración: `string` con `->default('…')` y comentario inline (igual que
`products.status` en el repo). Nunca `enum()` de MySQL — string + validación en la app.

---

## 3. Enums PHP

- Van en `app/Domain/{Contexto}/Enums/` (ver `.ai/rules/domain.md`).
- **Clave** `TitleCase`; **`value`** = el literal exacto de la BD (MAYÚSCULA para
  estado, minúscula snake_case para tipo).
- Con método `etiqueta(): string` en español para la UI.

```php
enum TipoSucursal: string
{
    case Tienda = 'tienda';
    case Almacen = 'almacen';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Tienda => 'Tienda',
            self::Almacen => 'Almacén',
        };
    }
}

enum EstadoBanner: string
{
    case Activo = 'ACTIVO';
    case Inactivo = 'INACTIVO';
    // ...
}
```

En el modelo: `protected $casts = ['tipo' => TipoSucursal::class, 'estado' => EstadoBanner::class];`

---

## 4. Dinero

- **Siempre `decimal(10, 2)`** para todo monto en BOB. Ej. `Bs 189,90` → `189.90`.
- Nunca `float`/`double` (redondeo binario). Nunca enteros de centavos.
- Nombre de columna: el concepto (`precio`, `precio_oferta`, `subtotal`, `total`,
  `costo_envio_defecto`, `umbral_envio_gratis`, `monto_minimo_pedido`). Sin sufijo.
- `->default(0)` si el concepto siempre tiene valor; `->nullable()` sólo si admite "sin definir"
  (`precio_oferta`).
- En el modelo: `protected $casts = ['precio' => 'decimal:2'];` — se maneja como string decimal;
  operar con `bcmath` / `Brick\Math`, nunca convertir a float.
- El formateo a `Bs 1.234,56` se hace en el borde (Resource / helper), nunca en la BD ni en el template.
- `decimal(10, 2)` topa en `Bs 99.999.999,99`; si un concepto pudiera superarlo, `decimal(12, 2)`.
- **Porcentajes de impuesto** (IVA 13, IT 3): `decimal(5, 2)` — no son dinero, pero también decimales.

---

## 5. Migraciones — forma

Igual que las del repo (`database/migrations/2026_08_28_012831_create_products_table.php`):
clase anónima, `$table->id()`, FK con `->constrained()->nullOnDelete()` /
`->cascadeOnDelete()` según el caso, enums como `string` con `default()` + comentario,
dinero `decimal(10, 2)`, `$table->timestamps()`, índices al final.

- Charset/collation por defecto del proyecto (`utf8mb4` / `utf8mb4_unicode_ci`).
- `json` para listas o config anidada real (`redes_sociales`, `correos_notificacion_pedido`,
  `configuracion` de un método de pago). No para datos que se consultan/filtran.
- MariaDB 11.7 → `json` y expresiones por defecto disponibles.

---

## 6. Tablas de una sola fila (singleton) — `empresa`, `seccion_home`

- Se siembran en un seeder con `firstOrCreate` / `updateOrCreate` por una clave estable
  (`id => 1`).
- El modelo expone un helper cacheado: `Empresa::actual()`.
- Un guardián en el modelo (`saving`) impide crear filas de más cuando corresponda.

---

## 7. Factories y seeders

- Factory por cada modelo, en `database/factories`, namespace `Database\Factories`,
  nombre en español (`EmpresaFactory`, `BannerFactory`).
- El modelo (fuera de `App\Models`) declara `protected static function newFactory()`.
- `faker` con locale `es_ES` o datos fijos coherentes con Bolivia (departamentos reales,
  NIT con formato boliviano, teléfonos +591).

---

## 8. Contexto de dominio

Modelos en `app/Domain/{Contexto}/Models` (ver `.ai/rules/domain.md`). Contextos nuevos
también en español. Hoy existen `Acceso` (administrador, roles) y `Tienda` (empresa).

## 9. Consultas — el trabajo lo hace la BD, no PHP

Filtrar, ordenar, agrupar, contar, sumar y **paginar** se hacen en la base de datos
(query builder / Eloquent / SQL cuando convenga), **nunca** cargando colecciones a
memoria (`Model::all()->filter()`, `->get()->count()`, paginar en el cliente).

- Paginación **server-side siempre** en listados.
- `select()` sólo lo necesario · eager loading explícito (N+1 = 0) · `chunkById`/`lazy`
  en procesos masivos.
- Objetos Query (`app/Domain/{Contexto}/Queries`) devuelven un `Builder` componible;
  filtro/orden con **whitelist** de columnas (nada arbitrario desde el request).
- Un índice nuevo por cada filtro u orden frecuente que se agregue.
- SQL crudo (`selectRaw`, CTEs, window functions, full-text) permitido, **parametrizado**.

Regla completa y excepciones: `.ai/rules/domain.md#consultas`.

### 9.1 Por qué importa tanto: el destino es un hosting compartido

La aplicación se desplegará en **hosting compartido** (Hostinger / HostGator o
similar, ver `docs/CONTEXTO-NEGOCIO.md#9`). Ahí PHP corre con memoria, tiempo de
ejecución y procesos simultáneos limitados, y **no hay Redis, workers permanentes ni
Octane**. Por eso el trabajo proporcional al volumen de datos va a SQL, no a PHP.

Pero el servidor MySQL/MariaDB **también es compartido** y con límites por cuenta
(conexiones, CPU, consultas lentas cortadas). "Llevar la carga a SQL" significa
**consultas precisas**, no consultas pesadas:

- **Toda consulta de listado o filtro frecuente usa índice.** Antes de dar por buena una
  consulta nueva sobre tablas que crecen (`producto`, `producto_variante`, pedidos…),
  revisa su `EXPLAIN`: nada de `type: ALL` sobre tablas grandes en rutas públicas.
- **Siempre acotada.** `paginate()` / `limit()`; nunca un `->get()` sin límite en una
  petición web. Procesos masivos con `chunkById()`/`lazy()` y, si tardan, por cron.
- **Pocas idas y vueltas.** Cada consulta cuesta una ida al servidor compartido: N+1 = 0,
  agregados en una sola consulta (`selectRaw` con `sum(case when …)`), subconsultas
  en lugar de bucles que consultan.
- **Evita en rutas calientes** (storefront, listados): `LIKE '%texto%'` sobre tablas
  grandes (no usa índice; prefiere prefijo o FULLTEXT), subconsultas correlacionadas en
  el `WHERE` sobre miles de filas, y `ORDER BY` sobre expresiones calculadas.
- **Lo que se lee mucho y cambia poco, a caché** (driver `database` o `file`, que son
  los disponibles): menús de categorías, contadores del home, opciones de filtros.
  Invalidar en la Action que escribe.
- **Compatibilidad de versión.** Antes de usar CTEs o window functions en SQL crudo,
  confirma la versión del motor del plan contratado (necesitan MySQL 8.0+ /
  MariaDB 10.2+). El query builder de Laravel ya se adapta solo en los casos que
  cubre (p. ej. `limit` en eager loading); tu SQL crudo, no.
- PHP sólo recorre **colecciones ya pequeñas y acotadas** (las variantes de un producto,
  las 15 filas de una página). Un cálculo sobre una fila (IVA de un precio) en PHP está
  bien: su costo no crece con los datos.
