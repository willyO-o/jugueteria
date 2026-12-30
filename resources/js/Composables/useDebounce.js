import { watch } from 'vue';

/**
 * Observa `source` y llama a `callback` sólo después de `delay` ms sin cambios.
 * Usado para búsquedas de tabla del admin (evita una visita Inertia por tecla).
 */
export function watchDebounced(source, callback, delay = 300) {
    let timer = null;
    watch(source, (value) => {
        if (timer) clearTimeout(timer);
        timer = setTimeout(() => callback(value), delay);
    });
}
