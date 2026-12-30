/** El enlace de WhatsApp de la tienda con otro mensaje; `null` si la tienda aún no cargó su número. */
export function whatsappCon(url, mensaje) {
    return url ? `${url.split('?')[0]}?text=${encodeURIComponent(mensaje)}` : null;
}

/** Color de «ladrillo» según la posición. Clases completas: Tailwind elimina las que se arman en tiempo de ejecución. */
const LADRILLOS = ['bg-primary text-primary-foreground', 'bg-accent text-accent-foreground', 'bg-secondary text-secondary-foreground'];
export const colorLadrillo = (indice) => LADRILLOS[indice % LADRILLOS.length];
