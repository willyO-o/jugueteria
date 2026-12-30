import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Nombre de la tienda tal como está en la base de datos (`empresa.nombre_comercial`), su inicial y el favicon. Lo comparte `HandleInertiaRequests::marca()` en todas las
 * páginas (tienda y panel); si la empresa no tiene nombre, el servidor ya manda `APP_NAME`.
 *
 * Es la única fuente del nombre en el panel: nada de escribirlo a mano en los componentes.
 */
export function useMarca() {
    const page = usePage();

    const nombre = computed(() => (page.props.marca?.nombre ?? '').trim() || 'Panel');

    // Primera letra o dígito (Array.from no parte un carácter compuesto); «Ñandú» → «Ñ».
    const inicial = computed(() => {
        const primera = Array.from(nombre.value).find((caracter) => /[\p{L}\p{N}]/u.test(caracter));
        return (primera ?? nombre.value.charAt(0)).toLocaleUpperCase('es');
    });

    // Favicon subido en Configuración › General (`empresa.favicon`), o `null` si no hay.
    const faviconUrl = computed(() => page.props.marca?.faviconUrl || null);

    return { nombre, inicial, faviconUrl };
}
