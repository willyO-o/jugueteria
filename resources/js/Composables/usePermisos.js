import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Permisos del usuario del panel para mostrar u ocultar botones y enlaces (`auth.can`, slug => true, que comparte
 * `HandleInertiaRequests`; el súper administrador los trae todos). Es sólo presentación: la autorización real la
 * hace el servidor en cada controlador (`#[Middleware('permiso:{modulo}')]`), así que ocultar un botón nunca es
 * la única barrera.
 *
 *   const { puede, puedeGestionar } = usePermisos();
 *   <button v-if="puedeGestionar('marcas')">Nueva marca</button>
 *   <button v-if="puede('gastos.anular')">Anular</button>
 */
export function usePermisos() {
    const page = usePage();
    const permisos = computed(() => page.props?.auth?.can ?? {});

    /** @param {string} permiso p. ej. `pedidos.ver`, `gastos.anular` */
    const puede = (permiso) => Boolean(permisos.value?.[permiso]);

    /** Crear, editar, activar/desactivar y eliminar en un módulo. @param {string} modulo */
    const puedeGestionar = (modulo) => puede(`${modulo}.gestionar`);

    /** Al menos uno de los permisos. @param {string[]} lista */
    const puedeAlguno = (lista) => lista.some(puede);

    return { puede, puedeGestionar, puedeAlguno };
}
