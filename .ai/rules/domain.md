---
paths:
  - 'app/Domain/**'
---

# Domain

## Capa de dominio: app/Domain/{Contexto}
La lógica de negocio vive en `app/Domain/{Contexto}/`, no en `app/Models`. Subcarpetas: `Models/`, `Enums/`, `Queries/`, `Actions/`, `DTOs/`, `Services/`. Los modelos Eloquent van en `app/Domain/{Contexto}/Models` con namespace `App\Domain\{Contexto}\Models`; como no están bajo `App\Models`, cada modelo declara `protected static function newFactory()` devolviendo su factory (factories en `database/factories`, namespace `Database\Factories`). Objetos Query exponen `builder(): Builder` + métodos de conveniencia. Los cálculos de negocio (precios, estados) viven sólo en el dominio; el storefront recibe vistas ya resueltas vía Resources en `app/Http/Resources/Storefront`.

**Nombres:** contextos, tablas, modelos y columnas van en **español** (ver `.ai/rules/database.md` + skill `convenciones-base-datos`). Contextos existentes: `Acceso` (personal, roles y permisos), `Tienda` (`Empresa`, carrito, numeración), `Catalogo` (categorías, marcas, productos), `Inventario`, `Compra` y `Pedido` (clientes, pedidos/ventas, pagos). Nada nuevo en inglés.

**Dinero:** **`decimal(10, 2)`** para todo monto en BOB (cast `decimal:2`, operar con `bcmath`) — contexto Bolivia (BOB; ver skill `facturacion-siat-bolivia`). Tasas de impuesto en `decimal(5,2)`.

**Enums** con claves `TitleCase` y `value` = literal de la BD (`estado` en MAYÚSCULA, `tipo` en minúscula snake_case).

## Consultas: el trabajo lo hace la base de datos, no PHP
Filtrar, ordenar, agrupar, contar, sumar/promediar, limitar y **paginar** se hacen en la BD (query builder / Eloquent / SQL cuando convenga), nunca cargando colecciones a memoria para procesarlas.

- **Prohibido** sobre datasets no acotados: `Model::all()->filter()/->where()/->sortBy()/->groupBy()/->sum()/->pluck()`, `->get()->count()`, `collect($rows)->paginate()`. Usar `->where()`, `->whereIn()`, `->orderBy()`, `->count()`, `->exists()`, `->sum('col')`, `->paginate()`, `withCount()`, `withSum()`, `selectRaw()`, subconsultas.
- **Paginación server-side siempre** en listados (`->paginate()` / `->simplePaginate()` / `->cursorPaginate()`). Nunca traer miles de filas para paginar en el cliente o en memoria.
- `select()` sólo las columnas que se usan. Eager loading explícito (`with()`, `loadMissing()`) para matar N+1 — nunca lazy loading dentro de un bucle.
- Procesos masivos: `chunkById()` / `lazy()` / `cursor()`, nunca `->get()` de todo.
- Reportes y agregados: `groupBy` + funciones SQL (o una vista / consulta dedicada), no sumando en un `foreach`.
- **Objetos Query** (`app/Domain/{Contexto}/Queries`) devuelven `builder(): Builder` componible; quien llama decide `get`/`paginate`/`count`. La lógica de filtro/orden vive ahí, parametrizada y con **whitelist** de columnas ordenables/filtrables (nunca `orderBy`/columna arbitraria desde el request).
- Al añadir un filtro u orden nuevo y frecuente → añadir su **índice** en una migración.
- SQL crudo (`DB::select`, `selectRaw`, `whereRaw`, CTEs, window functions, full-text) permitido cuando el builder no da — siempre **parametrizado** (`?` / bindings), nunca concatenando entrada del usuario.
- **Excepción:** una relación ya cargada y pequeña (`$publicacion->imagenes` con pocas filas) sí se recorre en PHP.

## El stock sólo cambia por `LibroDeInventario`
`producto.stock` nunca se asigna ni se incrementa a mano: todo cambio pasa por `App\Domain\Inventario\Services\LibroDeInventario::registrar()`, que escribe el movimiento y el saldo en la misma transacción, después de `bloquear()` los productos. `producto.costo` cambia al recibir una compra o en la ficha (permiso `productos.costos`).

## Un incumplimiento de regla de negocio lanza `ReglaDeNegocioException`
Su mensaje lo lee el usuario: `bootstrap/app.php` lo convierte en `flash.error` y vuelve atrás. No se atrapa en los controladores.

## Pedido y venta son el mismo documento
Un pedido web nace `PENDIENTE` y no aparta stock; al confirmar descuenta stock y fija `vendido_en`. «Ventas» = pedidos con `vendido_en`. Cancelar exige anular antes los pagos y devuelve el stock.
