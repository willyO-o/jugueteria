---
paths:
  - 'resources/js/Components/Admin/Forms/**'
---

# Forms

## Modal que hace POST y el servidor rechaza con flash de error: no lo cierres
Un `router.post`/`form.post` con redirect + `->with('error', …)` cuenta como `onSuccess` de Inertia. Para que el modal no pierda lo escrito, cierra sólo si no hay error: `onSuccess: (page) => { if (!page.props.flash?.error) emit('close'); }`. Las fechas «de hoy» que valida el servidor (`before_or_equal:today`) se arman con la hora local; `toISOString()` da la fecha UTC y en Bolivia ya es «mañana» desde las 20:00. Los importes tecleados se operan en centavos enteros, nunca con float (ver `Utils/dinero.js`).

## Alta de un dato paramétrico sin salir del formulario: el mismo modal del módulo + `creada`
Para crear un registro auxiliar (categoría, marca…) desde otro formulario NO se hace un formulario nuevo: se reutiliza el modal de su módulo (el mismo para crear y editar) con la prop `preservar-estado` y se escucha `@guardada="(id) => …"` para seleccionar lo nuevo. El modal postea con `preserveState` (lo escrito y el estado local de la página sobreviven) y, sólo en un alta y sin flash de error, emite `guardada` con `page.props.flash.creada.id`; el `store` del controlador responde `back()->with('creada', ['id' => …])` y la página recibe la lista ya con la entrada nueva. El botón va en el slot `#accion` de `AdminField` (`mp-admin-field-accion`, «+ Nuevo/Nueva») y sólo con `puedeGestionar('{modulo}')`. Si el modal necesita opciones del servidor, salen de una sola fuente compartida, nunca copiadas en cada controlador.
