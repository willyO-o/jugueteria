/**
 * Geografía mínima de Bolivia para los mapas del admin.
 *
 * `LIMITES_BOLIVIA` es el MISMO rectángulo que valida el servidor
 * (`StoreSucursalRequest::LATITUD` / `LONGITUD`): un punto fuera de él se rechazaría al
 * guardar, así que el mapa no lo deja elegir. Si cambia allí, cambia aquí.
 */

/** [sur, norte] y [oeste, este], con margen respecto a la frontera real. */
export const LIMITES_BOLIVIA = {
    latitud: [-23, -9],
    longitud: [-70, -57],
};

/** Vista inicial cuando aún no hay departamento ni punto elegido. */
export const CENTRO_BOLIVIA = { lat: -16.7, lng: -64.7, zoom: 5 };

/** Capital de cada departamento (clave = valor del enum `Departamento`) para centrar el mapa. */
export const CENTROS_DEPARTAMENTO = {
    la_paz: { lat: -16.4897, lng: -68.1193, zoom: 12 },
    santa_cruz: { lat: -17.7833, lng: -63.1821, zoom: 12 },
    cochabamba: { lat: -17.3895, lng: -66.1568, zoom: 12 },
    oruro: { lat: -17.9647, lng: -67.106, zoom: 13 },
    potosi: { lat: -19.5836, lng: -65.7531, zoom: 13 },
    chuquisaca: { lat: -19.0196, lng: -65.2619, zoom: 13 },
    tarija: { lat: -21.5355, lng: -64.7296, zoom: 13 },
    beni: { lat: -14.8333, lng: -64.9, zoom: 13 },
    pando: { lat: -11.0267, lng: -68.7692, zoom: 13 },
};

/** ¿Cabe el punto en el rectángulo de Bolivia? */
export function dentroDeBolivia(lat, lng) {
    return (
        Number.isFinite(lat)
        && Number.isFinite(lng)
        && lat >= LIMITES_BOLIVIA.latitud[0] && lat <= LIMITES_BOLIVIA.latitud[1]
        && lng >= LIMITES_BOLIVIA.longitud[0] && lng <= LIMITES_BOLIVIA.longitud[1]
    );
}

/**
 * Número desde lo que escribió la persona: acepta coma decimal ("-17,78"). Devuelve `null`
 * si está vacío o no es un número (ni `Number('')` = 0 ni NaN se cuelan como coordenada).
 */
export function aNumero(valor) {
    if (valor === null || valor === undefined || String(valor).trim() === '') return null;

    const numero = Number(String(valor).trim().replace(',', '.'));

    return Number.isFinite(numero) ? numero : null;
}

/** Seis decimales (~10 cm): sobra para una puerta de tienda y cabe en `decimal(10,7)`. */
export function redondearCoordenada(valor) {
    return Math.round(valor * 1e6) / 1e6;
}
