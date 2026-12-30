import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * `true` mientras se cumple la media query, y se actualiza sola al cambiar la
 * ventana (girar la tableta, redimensionar). Sirve para renderizar UNA sola
 * versión de un componente en vez de dos ocultas con CSS: así las imágenes no se
 * descargan dos veces.
 *
 * @param {string} consulta p. ej. `(min-width: 1024px)`
 * @returns {import('vue').Ref<boolean>}
 */
export function useMediaQuery(consulta) {
    const coincide = ref(typeof window !== 'undefined' && window.matchMedia(consulta).matches);
    let lista = null;

    const actualizar = (evento) => {
        coincide.value = evento.matches;
    };

    onMounted(() => {
        lista = window.matchMedia(consulta);
        coincide.value = lista.matches;
        lista.addEventListener('change', actualizar);
    });

    onBeforeUnmount(() => lista?.removeEventListener('change', actualizar));

    return coincide;
}
