# QA y definición de terminado — Admin

## 1. Checklist visual

**Layout**: ancho del sidebar, alto del topbar, padding de página, alineación de cards, consistencia de grid.

**Tablas**: alto de fila, alineación de columnas, truncado, badges de estado, acciones, paginación.

**Formularios**: alineación de labels, alto de inputs, validación, estados disabled/loading.

**Dashboard**: jerarquía de KPIs, proporciones de gráficos, balance de cards, sin saturación visual.

**Facturación**: layout de dos columnas (documento + acciones) coherente con `assets/reference-screenshots/invoice.jpg`, totales recalculados en servidor, estados de factura usando los mismos badges del resto del admin.

**Responsive**: probar en `375 · 390 · 768 · 1024 · 1280 · 1440 · 1536px`.

## 2. Definición de terminado

Una feature del admin está completa solo cuando:
- Usa `AdminLayout`.
- Vive en `Pages/Admin`, con controller en `Controllers/Admin` y requests en `Requests/Admin`.
- Existe autorización (Policy/Gate/Permission), no solo ocultar botones en Vue.
- Existe validación de servidor.
- Existen estados de carga, vacío y error.
- El comportamiento responsive funciona.
- El estado de query (filtros/orden/página) se preserva en la URL donde aplica.
- No duplica componentes de UI ya existentes.
- No introduce reglas de negocio en Vue.
- No mezcla conceptos de storefront y admin.
- Ha pasado el checklist visual de esta referencia.

## 3. Instrucciones para el agente de código (Claude Code)

1. Lee esta skill antes de implementar UI del admin.
2. Inspecciona el proyecto existente antes de crear archivos nuevos.
3. Reutiliza primitivas de UI ya existentes (`AdminTable`, `AdminModal`, etc.).
4. Nunca coloques páginas del admin bajo `Pages/Storefront`.
5. Nunca coloques controllers del storefront en `Controllers/Admin`.
6. Nunca implementes autorización solo en Vue.
7. Mantén las reglas de negocio fuera de los templates.
8. Usa paginación server-side para colecciones grandes.
9. Preserva el estado de filtro/orden/página en la URL.
10. No dupliques componentes de tabla/filtro/modal.
11. Mantén el admin visualmente distinto del storefront.
12. Usa Índigo/Violeta como acento de interacción restringido — nunca como color dominante.
13. Mantén superficies blancas y fondos casi-blancos.
14. Prefiere bordes y spacing sobre sombras pesadas.
15. Usa tipografía Inter/system.
16. Mantén las tablas compactas pero legibles.
17. Usa la UX de variantes/inventario específica de indumentaria (incluye rango edad/estatura para Niños).
18. Haz que el contenido del CMS sea gestionable sin hardcodear bloques de campaña.
19. No copies branding, código fuente propietario ni activos de Vuexy/Pixinvent — traduce el patrón, no el pixel.
20. El módulo de facturas se relaciona con `Order` (no lo dupliques como entidad aislada) y usa los mismos badges/estados que el resto del admin.
21. Antes de terminar, verifica contra Laravel Boost (`laravel-boost.md`) y corre el checklist visual de esta referencia comparando contra `assets/reference-screenshots/`.

## 4. Declaración visual final

El admin debe sentirse como un **centro de operaciones profesional detrás de una marca de moda premium**.

```
Storefront:  Editorial · Moda · Fotografía · Minimal · Blanco/Negro
Admin:       Operacional · Data-driven · Índigo/Slate · Estructurado · Eficiente
```
Ambos deben sentirse parte del mismo ecosistema de producto, pero **nunca** deben verse como la misma plantilla de página.
