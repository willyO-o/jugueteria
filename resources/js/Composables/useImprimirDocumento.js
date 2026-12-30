import { onUnmounted, ref } from 'vue';

/**
 * Imprime una hoja imprimible suelta sin salir de la pantalla: la carga en un
 * iframe fuera de la vista (mismo origen, `?embed=1`) y llama a su `window[nombreGlobal].imprimir()`, que prepara la
 * página (en rollo, el largo exacto del ticket) y abre el diálogo del navegador sólo con esa hoja.
 *
 * El iframe se queda fuera de la pantalla y no oculto (`display:none` o tamaño 0): así la hoja se mide con su ancho real.
 *
 * @param {string} [nombreGlobal]  API que expone la hoja (ver `Utils/documentoImprimible.js`)
 */
export function useImprimirDocumento(nombreGlobal = 'notaVentaDocumento') {
    const imprimiendo = ref(false);
    const error = ref(null);
    let marco = null;

    function quitarMarco() {
        marco?.remove();
        marco = null;
    }

    function conEmbed(url) {
        const destino = new URL(url, window.location.origin);
        destino.searchParams.set('embed', '1');

        return destino.toString();
    }

    /** Espera a que la hoja exponga su API (el módulo de Vite corre después del `load` en algunos navegadores). */
    function apiDe(ventana, intentos = 40) {
        return new Promise((resolver, rechazar) => {
            const buscar = (restantes) => {
                const api = ventana?.[nombreGlobal];
                if (api) return resolver(api);
                if (restantes <= 0) return rechazar(new Error('La hoja no cargó su impresión.'));
                setTimeout(() => buscar(restantes - 1), 75);
            };
            buscar(intentos);
        });
    }

    /**
     * @param {string} url  dirección de la hoja (con `formato`/`ancho` si se quiere otra copia)
     * @returns {Promise<boolean>} si se llegó a abrir el diálogo de impresión
     */
    function imprimir(url) {
        if (imprimiendo.value) return Promise.resolve(false);

        imprimiendo.value = true;
        error.value = null;
        quitarMarco();

        return new Promise((resolver) => {
            const iframe = document.createElement('iframe');
            iframe.setAttribute('aria-hidden', 'true');
            iframe.setAttribute('tabindex', '-1');
            iframe.title = 'Documento para imprimir';
            Object.assign(iframe.style, {
                position: 'fixed', left: '-10000px', top: '0', width: '900px', height: '1200px', border: '0',
            });

            iframe.addEventListener('load', async () => {
                try {
                    const api = await apiDe(iframe.contentWindow);
                    // Se retira al cerrar el diálogo (en Chrome `print()` bloquea; en Firefox no, y quitarlo antes
                    // cancelaría la impresión). El tiempo de respaldo cubre un navegador sin `afterprint`.
                    iframe.contentWindow.addEventListener('afterprint', () => setTimeout(() => {
                        if (marco === iframe) quitarMarco();
                    }, 300), { once: true });
                    setTimeout(() => {
                        if (marco === iframe) quitarMarco();
                    }, 120000);
                    await api.imprimir();
                    resolver(true);
                } catch {
                    error.value = 'No se pudo preparar la impresión. Abre la nota y usa «Imprimir».';
                    quitarMarco();
                    resolver(false);
                } finally {
                    imprimiendo.value = false;
                }
            }, { once: true });

            iframe.src = conEmbed(url);
            document.body.appendChild(iframe);
            marco = iframe;
        });
    }

    onUnmounted(quitarMarco);

    return { imprimir, imprimiendo, error };
}
