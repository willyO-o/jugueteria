import { onUnmounted, watch } from 'vue';

/**
 * Bloquea el scroll del `body` mientras una fuente reactiva (ref o getter,
 * lo que acepte `watch`) sea `true` — para overlays de página completa
 * (modales, drawers) que se posicionan sobre toda la ventana.
 *
 * El ancho de la scrollbar queda reservado siempre en el admin
 * (`scrollbar-gutter: stable` en `admin.css`), así que ocultarla aquí no
 * ensancha el documento ni produce un salto de layout detrás del overlay.
 */
export function useScrollLock(abierto) {
    function bloquear() {
        if (typeof document === 'undefined') return;
        document.body.style.overflow = 'hidden';
    }

    function desbloquear() {
        if (typeof document === 'undefined') return;
        document.body.style.overflow = '';
    }

    watch(abierto, (valor) => (valor ? bloquear() : desbloquear()));

    onUnmounted(() => {
        if (typeof abierto === 'function' ? abierto() : abierto.value) {
            desbloquear();
        }
    });
}
