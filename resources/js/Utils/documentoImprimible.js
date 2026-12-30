/**
 * Lo común de las hojas imprimibles sueltas: los
 * botones `[data-accion="imprimir"|"pdf"]` de la barra, «Descargar PDF» con html2pdf.js cargado sólo al pedirlo y una
 * API en `window[nombreGlobal]` para que el panel o el POS impriman la hoja embebida en un iframe (mismo origen).
 *
 * @param {object} config
 * @param {string} config.idHoja  id del elemento que se convierte a PDF
 * @param {string} [config.nombreGlobal]  si se da, expone `{ imprimir, descargarPdf }` en `window[nombreGlobal]`
 * @param {object|(hoja: HTMLElement) => object} config.opcionesPdf  opciones de html2pdf (o una función que las arma)
 * @param {string} config.archivoPorDefecto  nombre del PDF si la hoja no trae `data-archivo`
 * @param {(hoja: HTMLElement) => (void|Promise<void>)} [config.antesDeImprimir]  ajustes previos al diálogo
 * @returns {{ imprimir: () => Promise<void>, descargarPdf: () => Promise<void> }}
 */
export function montarDocumentoImprimible({ idHoja, nombreGlobal, opcionesPdf, archivoPorDefecto, antesDeImprimir }) {
    const hoja = () => document.getElementById(idHoja);

    async function imprimir() {
        const elemento = hoja();
        if (elemento && antesDeImprimir) await antesDeImprimir(elemento);
        window.print();
    }

    /** Durante la captura la hoja pierde la sombra y el relleno de pantalla (`en-pdf`): los márgenes los pone el PDF. */
    async function descargarPdf() {
        const elemento = hoja();
        if (!elemento) return;

        const { default: html2pdf } = await import('html2pdf.js');

        elemento.classList.add('en-pdf');

        try {
            const opciones = typeof opcionesPdf === 'function' ? opcionesPdf(elemento) : opcionesPdf;

            await html2pdf()
                .set({ ...opciones, filename: elemento.dataset.archivo || archivoPorDefecto })
                .from(elemento)
                .save();
        } finally {
            elemento.classList.remove('en-pdf');
        }
    }

    if (nombreGlobal) {
        window[nombreGlobal] = { imprimir, descargarPdf };
    }

    document.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;

        if (boton.dataset.accion === 'imprimir') {
            await imprimir();
            return;
        }

        if (boton.dataset.accion === 'pdf') {
            const texto = boton.textContent;
            boton.disabled = true;
            boton.textContent = 'Generando PDF…';

            try {
                await descargarPdf();
            } finally {
                boton.disabled = false;
                boton.textContent = texto;
            }
        }
    });

    return { imprimir, descargarPdf };
}
