import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { adminNavGroups } from '@/Components/Admin/Navigation/adminNavigation.js';
import { construirNavegacion } from '@/Utils/navegacionAdmin.js';

/**
 * Navegación del panel resuelta para la página actual (permisos del rol + URL activa).
 * Sidebar y barra de pestañas leen de aquí, así que nunca discrepan sobre qué está activo.
 *
 * @returns {{ grupos: import('vue').ComputedRef<Array>, hub: import('vue').ComputedRef<Object|null>, trail: import('vue').ComputedRef<Set<string>> }}
 */
export function useAdminNavigation() {
    const page = usePage();

    const navegacion = computed(() => construirNavegacion(adminNavGroups, {
        permisos: page.props?.auth?.can ?? null,
        rutaActual: page.url,
        resolverHref: (routeName) => route(routeName),
    }));

    return {
        grupos: computed(() => navegacion.value.grupos),
        hub: computed(() => navegacion.value.hub),
        trail: computed(() => navegacion.value.trail),
    };
}
