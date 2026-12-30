/**
 * Estructura de navegación del panel administrativo (sidebar + pestañas de sección).
 *
 * Criterio: lo que se usa a diario es un enlace directo del sidebar; las pantallas
 * hermanas de baja frecuencia (parametrización, catálogos auxiliares) se agrupan en
 * un HUB — una sola entrada del sidebar cuyas pantallas se recorren con pestañas
 * (`AdminSectionTabs`, dibujadas por `AdminLayout`). Cada pestaña sigue siendo su
 * propia ruta/página: URLs, controladores y permisos del servidor no cambian.
 *
 * Sección:
 *   { label: string, items: Item[] }        // se oculta sola si ningún ítem es visible
 *
 * Ítem:
 *   {
 *     label: string,
 *     icon?: string,              // nombre de AdminIcon (SVG inline) — NUNCA clases de fuente
 *     routeName?: string,         // ruta Ziggy → se resuelve con route()
 *     href?: string,              // URL directa (alternativa a routeName)
 *     exact?: boolean,            // sólo activo con la URL idéntica (no por prefijo): el dashboard
 *     soon?: boolean,             // sin pantalla todavía: se muestra deshabilitado ("Pronto")
 *     permission?: string|string[], // slug(s) `modulo.ver` — coinciden con AutorizarPermisoAdmin
 *     tabs?: Tab[],               // HUB: la entrada lleva a su primera pestaña con pantalla
 *     children?: Item[],          // submenú acordeón (sin uso hoy; sigue soportado por el sidebar)
 *   }
 *
 * Pestaña (dentro de `tabs`): { label, routeName, permission, soon? } — sin icono. Un hub se
 * muestra si el rol puede entrar al menos a una pestaña con pantalla; sus pestañas «Pronto»
 * quedan atenuadas al final de la barra (la hoja de ruta se ve sin ocupar sidebar).
 *
 * Añadir una pantalla nueva del panel: si es de uso diario → ítem directo; si es parametrización
 * o auxiliar de un tema existente → pestaña del hub que corresponda (el sidebar no crece).
 * Toda `routeName`/`permission` de este archivo la valida `NavegacionAdminTest`.
 */

export const adminNavGroups = [
    {
        label: 'General',
        items: [
            { label: 'Dashboard', icon: 'dashboard', routeName: 'admin.dashboard', exact: true, permission: 'dashboard.ver' },
        ],
    },
    {
        label: 'Sistema',
        items: [
            {
                label: 'Accesos',
                icon: 'shield',
                tabs: [
                    { label: 'Usuarios del panel', routeName: 'admin.administradores.index', permission: 'usuarios.ver' },
                    { label: 'Roles y permisos', routeName: 'admin.roles.index', permission: 'roles.ver' },
                ],
            },
        ],
    },
];
