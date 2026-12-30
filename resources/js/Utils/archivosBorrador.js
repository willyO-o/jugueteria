/**
 * Guarda los archivos (imágenes) de un borrador en IndexedDB.
 *
 * `localStorage` sólo admite texto y ~5 MB por sitio: una foto de producto ya no
 * cabe. IndexedDB, en cambio, guarda `File`/`Blob` tal cual y con cuota de
 * cientos de MB. El texto del borrador sigue en `localStorage`
 * (`useBorradorProducto.js`); aquí sólo van los binarios, con una clave que el
 * texto referencia.
 *
 * API nativa, sin dependencias: VueUse sólo cubre IndexedDB a través de
 * `@vueuse/integrations` + `idb-keyval`, y para cuatro operaciones no compensa
 * otro paquete.
 *
 * Todo es "mejor esfuerzo": si el navegador no ofrece IndexedDB (algunos modos
 * privados), las funciones no fallan — devuelven `null`/`false` y el borrador
 * se queda sin imágenes, que es lo que el formulario avisa.
 */

const NOMBRE_BD = 'mp-admin-borradores';
const ALMACEN = 'archivos';

let conexion = null;

function abrir() {
    if (typeof indexedDB === 'undefined') return Promise.resolve(null);

    conexion ??= new Promise((resolve) => {
        try {
            const peticion = indexedDB.open(NOMBRE_BD, 1);
            peticion.onupgradeneeded = () => peticion.result.createObjectStore(ALMACEN);
            peticion.onsuccess = () => resolve(peticion.result);
            peticion.onerror = () => resolve(null);
            peticion.onblocked = () => resolve(null);
        } catch {
            resolve(null);
        }
    });

    return conexion;
}

/** Envuelve una operación de IndexedDB en una promesa que nunca rechaza. */
async function operar(modo, accion) {
    const bd = await abrir();
    if (!bd) return null;

    return new Promise((resolve) => {
        try {
            const transaccion = bd.transaction(ALMACEN, modo);
            const peticion = accion(transaccion.objectStore(ALMACEN));
            transaccion.oncomplete = () => resolve(peticion?.result ?? true);
            transaccion.onerror = () => resolve(null);
            transaccion.onabort = () => resolve(null);
        } catch {
            resolve(null);
        }
    });
}

/** @returns {Promise<boolean>} si el archivo quedó guardado */
export async function guardarArchivo(clave, archivo) {
    return (await operar('readwrite', (almacen) => almacen.put(archivo, clave))) !== null;
}

/** @returns {Promise<File|Blob|null>} */
export async function leerArchivo(clave) {
    const resultado = await operar('readonly', (almacen) => almacen.get(clave));
    return resultado instanceof Blob ? resultado : null;
}

/**
 * Borra los archivos de un borrador (`prefijo` = `contexto:`) salvo los que
 * `conservar` todavía referencia. Así una imagen quitada del formulario no se
 * queda ocupando espacio en el navegador.
 *
 * @param {string} prefijo
 * @param {Set<string>} [conservar]
 */
export async function limpiarArchivos(prefijo, conservar = new Set()) {
    await operar('readwrite', (almacen) => {
        const cursor = almacen.openCursor(IDBKeyRange.bound(prefijo, `${prefijo}￿`));
        cursor.onsuccess = () => {
            const actual = cursor.result;
            if (!actual) return;
            if (!conservar.has(actual.key)) actual.delete();
            actual.continue();
        };
        return cursor;
    });
}
