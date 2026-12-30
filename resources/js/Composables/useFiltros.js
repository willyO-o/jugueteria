import { computed, reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * Filtros de un listado del panel, guardados en la URL. Cada cambio pide la página 1 al servidor; el texto de
 * `buscar` espera a que se termine de escribir.
 *
 * @param {string} ruta nombre de la ruta del listado
 * @param {Record<string, any>} iniciales los `filtros` que devolvió el servidor
 * @param {{ enviarVacios?: string[] }} opciones claves que se envían aunque estén vacías (tienen un valor por defecto en el servidor)
 */
export function useFiltros(ruta, iniciales, { enviarVacios = [] } = {}) {
    const normalizar = (valores) => Object.fromEntries(Object.entries(valores).map(([clave, valor]) => [clave, valor ?? '']));
    const filtros = reactive(normalizar(iniciales));
    let espera = null;

    function visitar(extra = {}) {
        clearTimeout(espera);
        const consulta = Object.fromEntries(Object.entries(filtros).filter(([clave, valor]) => valor !== '' || enviarVacios.includes(clave)));
        router.get(route(ruta), { ...consulta, ...extra }, { preserveState: true, preserveScroll: true, replace: true });
    }

    watch(() => filtros.buscar, () => {
        clearTimeout(espera);
        espera = setTimeout(visitar, 350);
    });
    watch(
        () => Object.entries(filtros).filter(([clave]) => clave !== 'buscar').map(([, valor]) => valor),
        () => visitar(),
    );

    const hayFiltros = computed(() => Object.values(filtros).some((valor) => valor !== ''));

    function limpiar() {
        Object.keys(filtros).forEach((clave) => {
            filtros[clave] = '';
        });
    }

    return { filtros, hayFiltros, limpiar, irAPagina: (page) => visitar({ page }) };
}
