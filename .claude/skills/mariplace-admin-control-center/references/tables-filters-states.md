# Tablas, filtros, estados y modales

## 1. Tablas

Interacción primaria del admin. Reglas: altura de fila consistente, bordes horizontales sutiles, sin sombras pesadas, header sticky cuando ayude, selección por checkbox, acciones masivas, paginación, visibilidad de columnas donde sea útil, columnas ordenables, filtros persistentes.

Paginación recomendada:
```
«  ‹  1  2  3  …  10  ›  »
```
Con muchas páginas, nunca renderices cada número — usa: primera, anterior, páginas cercanas, elipsis, última, siguiente.

## 2. Filtros

Soportar: búsqueda, select, multi-select, rango de fecha, rango numérico, estado, booleano.

Layout desktop preferido:
```
[Buscar]
[Estado] [Categoría] [Stock] [Fecha]
[Aplicar] [Limpiar]
```
Filtros simples pueden auto-aplicarse al cambiar; queries costosas usan un botón explícito `Aplicar filtros`. El componente de filtros debe soportar ambos modos.

## 3. Arquitectura de query-state

Las páginas de listado mantienen filtros en **query params de la URL**:
```
/admin/products?search=vestido&category=12&status=published&stock=low&page=2&per_page=25&sort=created_at&direction=desc
```
Requisitos: URLs compartibles, soporte de back/forward del navegador, preservación de paginación y filtros, navegación vía Inertia, sin estado duplicado entre URL y frontend.

Backend: nunca aceptar `orderBy`, columna, relación o fragmento SQL arbitrario desde el navegador — siempre whitelist de columnas ordenables/filtrables (ver `backend-architecture.md#reglas-de-query`).

## 4. Acciones masivas

Productos/pedidos/clientes soportan, donde aplique: `Seleccionar todo · Seleccionar visibles · Cambiar estado · Eliminar/archivar · Exportar · Asignar categoría · Actualizar precio`.

Operaciones peligrosas requieren confirmación:
```
¿Archivar 24 productos?
Esta acción puede revertirse desde el archivo.
[Cancelar] [Archivar]
```

## 5. Estados vacíos

Nunca mostrar un panel blanco vacío sin contexto:
```
No se encontraron productos
Intenta cambiar tus filtros o crea un nuevo producto.
[Limpiar filtros] [+ Agregar producto]
```
El estado vacío explica qué pasó y qué puede hacer el usuario a continuación.

## 6. Estados de carga

Usar: skeletons, indicadores de progreso, estados de carga en botones, filas de tabla en carga. Evitar reemplazar toda la aplicación con un spinner. En navegación Inertia: preservar el layout, mostrar feedback de carga localizado, prevenir envíos duplicados.

## 7. Estados de error

Formularios: validación inline por campo, resumen para formularios complejos, preservar datos ingresados cuando sea seguro hacerlo.

Páginas:
```
Algo salió mal
Intentar de nuevo
```
Nunca exponer stack traces ni errores de base de datos al usuario.

## 8. Modales y drawers

Modales para: confirmación, formularios pequeños, ediciones rápidas (ver ejemplo real en `assets/reference-screenshots/modal.jpg`, usado en `cms-media-invoice.md#facturación`).

Drawers para: filtros, detalle, preview rápido de producto, preview de pedido.

Nunca metas un flujo grande de varios pasos dentro de un modal pequeño — eso va en una página completa con `AdminFormSection` por pasos.
