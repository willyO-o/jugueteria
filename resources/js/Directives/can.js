import { usePage } from '@inertiajs/vue3';

/**
 * Muestra u oculta un elemento según los permisos del panel (`auth.can`, Laravel Permission):
 *
 *   <button v-can="'productos.gestionar'">…</button>          requiere el permiso
 *   <button v-can="['ventas.ver', 'pedidos.ver']">…</button>   basta uno (OR)
 *   <button v-can.all="['pedidos.ver', 'pedidos.cobrar']">…</button>   todos (AND)
 *
 * El elemento sigue en el DOM, oculto: un valor vacío o mal escrito oculta. Es sólo presentación; la autorización
 * real la hace el servidor (`#[Middleware('permiso:…')]`). Para decidir en el script, o cuando el elemento no debe
 * existir (una columna, un bloque con datos), usa `usePermisos()`.
 */
function aplicar(elemento, { value, modifiers }) {
    const permisos = usePage().props?.auth?.can ?? {};
    const pedidos = (Array.isArray(value) ? value : [value]).filter((p) => typeof p === 'string' && p !== '');
    const tiene = (permiso) => Boolean(permisos[permiso]);
    const autorizado = pedidos.length > 0 && (modifiers.all ? pedidos.every(tiene) : pedidos.some(tiene));

    elemento.hidden = !autorizado;
    // Con `hidden` no alcanza: una clase como `.flex` le gana.
    elemento.style.display = autorizado ? '' : 'none';
}

export default { mounted: aplicar, updated: aplicar };
