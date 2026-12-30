/**
 * Confirmación asíncrona reutilizable, sobre SweetAlert2.
 *
 * Ninguna página o componente importa `sweetalert2` directo: todo pasa por
 * aquí. Motivos:
 *   1. La librería se carga perezosa (dynamic import, junto a su CSS) la
 *      primera vez que se pide una confirmación — mismo criterio que
 *      ApexCharts en `AdminChart.vue` — así que ni el storefront ni el
 *      primer render del admin pagan su peso.
 *   2. El popup se reviste con los tokens/clases `.btn-admin-*` del panel
 *      (`buttonsStyling: false` + `customClass`) en vez del look por defecto
 *      de la librería, y reacciona solo al modo oscuro del admin porque
 *      usa los mismos tokens `--admin-*` que ya cambian con
 *      `[data-admin-theme]` (ver `admin.css`).
 *
 * Uso:
 *   const ok = await confirmarAccion({ titulo: 'Publicar cambios', texto: '¿Continuar?' });
 *   if (!ok) return;
 *
 * Atajo para el caso más común (eliminar):
 *   const ok = await confirmarEliminar('Eliminar banner', 'Se eliminará junto con su imagen.');
 *   if (!ok) return;
 */

/** Memoiza la carga: la librería y su CSS sólo se piden una vez por sesión. */
let cargaSweetAlert = null;

function cargarSweetAlert() {
    cargaSweetAlert ??= Promise.all([
        import('sweetalert2'),
        import('sweetalert2/dist/sweetalert2.min.css'),
    ]).then(([modulo]) => modulo.default);

    return cargaSweetAlert;
}

/** Escapa HTML — usar al interpolar datos del usuario/BD dentro de `html`. */
export function escaparHtml(valor) {
    const ENTIDADES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    return String(valor).replace(/[&<>"']/g, (caracter) => ENTIDADES[caracter]);
}

/**
 * @param {object} opciones
 * @param {string} opciones.titulo
 * @param {string} [opciones.texto] Cuerpo en texto plano.
 * @param {string} [opciones.html] Cuerpo con marcado simple (`<strong>`, etc.).
 *   Usa `escaparHtml()` sobre cualquier valor interpolado que no sea de confianza.
 * @param {string} [opciones.confirmarTexto]
 * @param {string} [opciones.cancelarTexto]
 * @param {'danger'|'primary'} [opciones.variante] Color del botón de confirmar.
 * @param {'warning'|'error'|'question'|'info'} [opciones.icono]
 * @returns {Promise<boolean>} `true` si el usuario confirmó.
 */
export async function confirmarAccion({
    titulo,
    texto,
    html,
    confirmarTexto = 'Confirmar',
    cancelarTexto = 'Cancelar',
    variante = 'danger',
    icono = 'warning',
} = {}) {
    const Swal = await cargarSweetAlert();

    const { isConfirmed } = await Swal.fire({
        title: titulo,
        text: html ? undefined : texto,
        html,
        icon: icono,
        showCancelButton: true,
        confirmButtonText: confirmarTexto,
        cancelButtonText: cancelarTexto,
        reverseButtons: true, // Cancelar a la izquierda, acción a la derecha — como AdminModal.
        focusCancel: true, // Una acción destructiva nunca es el foco por defecto.
        buttonsStyling: false,
        customClass: {
            container: 'mp-admin-swal-container',
            popup: 'mp-admin-swal-popup',
            title: 'mp-admin-swal-title',
            htmlContainer: 'mp-admin-swal-content',
            icon: 'mp-admin-swal-icon',
            actions: 'mp-admin-swal-actions',
            closeButton: 'mp-admin-swal-close',
            confirmButton: `btn-admin ${variante === 'danger' ? 'btn-admin-danger' : 'btn-admin-primary'}`,
            cancelButton: 'btn-admin btn-admin-secondary',
        },
    });

    return isConfirmed;
}

/** Atajo: confirmación de eliminación (icono de aviso, botón rojo, "Eliminar"). */
export function confirmarEliminar(titulo, html, opciones = {}) {
    return confirmarAccion({
        titulo,
        html,
        confirmarTexto: 'Eliminar',
        variante: 'danger',
        icono: 'warning',
        ...opciones,
    });
}
