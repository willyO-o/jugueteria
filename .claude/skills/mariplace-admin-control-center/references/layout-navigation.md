# Layout, navegación, responsive y accesibilidad

## 1. AdminLayout.vue — estructura

```
┌──────────────────────────────────────────────────────────────┐
│                         TOPBAR                                │
├───────────────┬──────────────────────────────────────────────┤
│               │                                                │
│    SIDEBAR    │                CONTENIDO                      │
│               │                                                │
└───────────────┴──────────────────────────────────────────────┘
```

Desktop: `sidebar 248–272px` · `topbar 64–72px` · contenido flexible (nunca ancho hardcodeado). El sidebar soporta modo compacto colapsado: `expandido 248px → colapsado 72px`.

## 2. Sidebar

**Header**: marca del admin (puede usar la marca de la tienda, pero debe leerse claramente como entorno administrativo, no como el storefront).

**Grupos de navegación** (`adminNavigation.js`). Criterio: lo de uso diario es un ítem directo; las pantallas hermanas de baja frecuencia (parametrización, catálogos auxiliares) van como **pestañas de un hub** — UNA entrada del sidebar cuya barra de pestañas (`AdminSectionTabs`, la dibuja `AdminLayout`) recorre sus pantallas. Cada pestaña sigue siendo su propia ruta:
```
OVERVIEW          Dashboard · Reportes (Pronto)

VENTAS            Punto de venta · Pedidos · Clientes · Facturas
                  Caja y cobros ▸ Historial de caja · Transacciones · Devoluciones (Pronto)

CATÁLOGO          Productos · Inventario (Pronto)
                  Clasificación ▸ Categorías · Marcas · Etiquetas · Atributos · Colecciones (Pronto)

TIENDA EN LÍNEA   Contenido ▸ Banners · Sección de inicio · Menús · Páginas
                  Marketing ▸ Cupones · Gift cards · Promociones · Campañas · Newsletter

SISTEMA           Configuración (riel lateral propio: General … Medios de pago, Envíos por zona)
                  Sucursales
                  Accesos ▸ Usuarios del panel · Roles y permisos · Log de actividad
```
Regla para pantallas nuevas y detalles de implementación: `.ai/rules/navigation.md`. El buscador Ctrl+K lista las mismas pantallas (filtradas por permisos), así que las pestañas siempre se alcanzan desde ahí.

Cada ítem puede tener: icono, label, badge, chevron (submenú). Ítem activo: `bg-admin-primary-soft` + `text-admin-primary` — nunca conviertas cada ítem en una píldora grande de color. Submenús con animación sutil.

## 3. Topbar

```
[Buscar / Command Center]        [idioma] [tema] [notificaciones] [usuario]
```

Buscador tipo command palette (`Ctrl+K` / `Cmd+K` en Mac) que cubre: Productos, Pedidos, Clientes, Páginas, Navegación. El atajo no debe interferir con el comportamiento normal del navegador cuando el usuario está escribiendo en un campo de texto.

Notificaciones: contador de no leídas, eventos de pedido, alertas de stock bajo, alertas de sistema. Permitir marcar leída / marcar todas / abrir el registro relacionado.

Menú de usuario: `Perfil · Preferencias · Actividad · Cerrar sesión`.

## 4. Responsive del admin

Desktop es el entorno primario, pero tablet/mobile deben seguir siendo usables.

```
Desktop:  sidebar + topbar + contenido
Tablet:   sidebar colapsado
Mobile:   topbar + navegación en drawer + contenido a una columna
```

Tablas:
```
Desktop → tabla completa
Tablet  → tabla condensada
Mobile  → cards / scroll horizontal / drawer de detalle
```
Una tabla nunca debe romper silenciosamente el ancho de la página.

Probar siempre en: `375 · 390 · 768 · 1024 · 1280 · 1440 · 1536px`.

## 5. Accesibilidad

Requerido: landmarks semánticos, navegación por teclado, foco visible, `aria-label`, diálogos y dropdowns accesibles, labels de formulario, asociación de errores, contraste suficiente, soporte de `prefers-reduced-motion`.

El color nunca es el único indicador de estado — ej. `● Publicado` debe llevar también texto, no solo un punto verde.
