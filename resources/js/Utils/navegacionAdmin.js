/**
 * Resuelve la navegación del panel (sidebar + barra de pestañas de cada hub) a
 * partir de `adminNavGroups`. Módulo puro — sin Vue, Inertia ni Ziggy — para que
 * se pueda razonar (y probar) sin navegador: las dependencias entran por argumento.
 *
 * Reglas que resuelve, en un solo lugar:
 * - Permisos: cada ítem/pestaña se filtra con `permisos` (`{ 'x.ver': true }`); sin
 *   mapa (`null`) todo es visible. Un grupo, hub o submenú sin nada visible se descarta.
 * - Hub (ítem con `tabs`): en el sidebar es UN enlace que lleva a su primera pestaña
 *   con pantalla; sus pestañas «Pronto» (`soon`) no llevan a ningún lado.
 * - Activo: gana SÓLO el enlace más específico que encaja con la URL (`/admin/pos/cajas`
 *   no enciende también `/admin/pos`). Un ítem `exact` (el dashboard) sólo encaja idéntico.
 */

/** Quita origen, query, hash y barra final: `https://x.test/admin/a/?p=1#b` → `/admin/a`. */
export function rutaDe(href) {
    if (!href) {
        return null;
    }

    const limpia = href.replace(/^https?:\/\/[^/]+/, '').split(/[?#]/)[0].replace(/\/+$/, '');

    return limpia === '' ? '/' : limpia;
}

function puede(permisos, permiso) {
    if (!permisos) {
        return true;
    }

    const lista = Array.isArray(permiso) ? permiso : [permiso].filter(Boolean);

    return lista.length === 0 || lista.some((slug) => permisos[slug]);
}

function encaja(actual, hoja) {
    return hoja.exact ? actual === hoja.ruta : actual === hoja.ruta || actual.startsWith(`${hoja.ruta}/`);
}

/**
 * @param {Array} grupos  `adminNavGroups`.
 * @param {{ permisos?: Object|null, rutaActual: string, resolverHref: (routeName: string) => string }} contexto
 * @returns {{ grupos: Array, hub: Object|null, trail: Set<string> }}
 *   `grupos`: árbol filtrado con `nodeKey`, `href` y `active` por nodo.
 *   `hub`: el hub al que pertenece la página actual (para dibujar sus pestañas), o `null`.
 *   `trail`: nodeKeys en el camino a la ruta activa (auto-abrir submenús y resaltar).
 */
export function construirNavegacion(grupos, { permisos = null, rutaActual, resolverHref }) {
    const actual = rutaDe(rutaActual) ?? '/';
    const hojas = [];

    function hrefDe(item) {
        if (item.soon) {
            return null;
        }

        return item.href ?? (item.routeName ? resolverHref(item.routeName) : null);
    }

    function hoja(item, nodeKey) {
        const href = hrefDe(item);
        const ruta = rutaDe(href);

        if (ruta) {
            hojas.push({ nodeKey, ruta, exact: Boolean(item.exact) });
        }

        return { ...item, nodeKey, href, children: null, tabs: null, active: false };
    }

    function hub(item, nodeKey) {
        const tabs = item.tabs
            .filter((tab) => puede(permisos, tab.permission))
            .map((tab) => hoja(tab, `${nodeKey} / ${tab.label}`));
        const primera = tabs.find((tab) => tab.href);

        // Sin ninguna pestaña con pantalla a la que el rol pueda entrar, el hub no lleva a nada.
        if (!primera) {
            return null;
        }

        return { ...item, nodeKey, href: primera.href, children: null, tabs, active: false };
    }

    function submenu(item, nodeKey) {
        const children = visibles(item.children, nodeKey);

        return children.length ? { ...item, nodeKey, href: null, children, tabs: null, active: false } : null;
    }

    function nodo(item, padre) {
        const nodeKey = padre ? `${padre} / ${item.label}` : item.label;

        if (Array.isArray(item.tabs)) {
            return hub(item, nodeKey);
        }

        return Array.isArray(item.children) ? submenu(item, nodeKey) : hoja(item, nodeKey);
    }

    function visibles(items, padre) {
        return items
            .filter((item) => puede(permisos, item.permission))
            .map((item) => nodo(item, padre))
            .filter(Boolean);
    }

    const arbol = grupos
        .map((grupo) => ({ label: grupo.label, items: visibles(grupo.items, grupo.label) }))
        .filter((grupo) => grupo.items.length > 0);

    // Un solo ganador: el enlace más específico (ruta más larga) que encaja con la URL.
    const ganador = hojas
        .filter((candidata) => encaja(actual, candidata))
        .sort((a, b) => b.ruta.length - a.ruta.length)[0];
    const claveActiva = ganador?.nodeKey ?? null;
    const trail = new Set();
    let hubActual = null;

    function marcar(nodos) {
        let alguno = false;

        for (const n of nodos) {
            const hijos = n.tabs ?? n.children;

            n.active = hijos ? marcar(hijos) : n.nodeKey === claveActiva;

            if (n.active) {
                trail.add(n.nodeKey);
                alguno = true;

                if (n.tabs) {
                    hubActual = n;
                }
            }
        }

        return alguno;
    }

    arbol.forEach((grupo) => marcar(grupo.items));

    return { grupos: arbol, hub: hubActual, trail };
}
