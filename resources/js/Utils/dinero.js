/**
 * Formateo y desglose de importes en bolivianos, del lado del cliente.
 *
 * Es el espejo de `App\Support\Dinero` y `App\Domain\Catalogo\Services\CalculadoraImpuesto`.
 * Existe duplicado a propósito: el formulario de producto muestra el desglose
 * de IVA y el margen **mientras se teclea**, y pedirlo al servidor en cada
 * pulsación sería una consulta por tecla. El servidor sigue siendo la
 * autoridad: recalcula y guarda lo suyo al enviar el formulario.
 *
 * Si cambia la fórmula de una parte, cambia la de la otra.
 */

const SIMBOLO = 'Bs';

/** `189.9` → `Bs 189,90`. Bolivia usa punto de miles y coma decimal. */
export function formatoBob(monto, { conSimbolo = true } = {}) {
    const numero = Number.isFinite(Number(monto)) ? Number(monto) : 0;
    const texto = numero.toLocaleString('es-BO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    return conSimbolo ? `${SIMBOLO} ${texto}` : texto;
}

/** Convierte lo que haya en un input a número; vacío o basura → 0. */
export function aNumero(valor) {
    if (valor === null || valor === undefined || valor === '') return 0;
    const numero = Number(String(valor).replace(',', '.'));
    return Number.isFinite(numero) ? numero : 0;
}

/** Redondeo comercial a 2 decimales, evitando el error binario de `0.1 + 0.2`. */
export function redondear(valor) {
    return Math.round((aNumero(valor) + Number.EPSILON) * 100) / 100;
}

/**
 * Descompone un precio en base imponible + IVA.
 *
 * @param {number|string} precio
 * @param {{ tasa: number|string, incluyeImpuesto: boolean, exento?: boolean }} opciones
 * @returns {{ neto: number, impuesto: number, conImpuesto: number, tasa: number }}
 */
export function desglosarImpuesto(precio, { tasa, incluyeImpuesto, exento = false }) {
    const base = redondear(precio);
    const porcentaje = aNumero(tasa);

    if (exento || porcentaje <= 0) {
        return { neto: base, impuesto: 0, conImpuesto: base, tasa: 0 };
    }

    const factor = porcentaje / 100;

    if (incluyeImpuesto) {
        // El precio ya trae el impuesto dentro: se extrae dividiendo por (1 + tasa).
        const neto = redondear(base / (1 + factor));
        return { neto, impuesto: redondear(base - neto), conImpuesto: base, tasa: porcentaje };
    }

    const impuesto = redondear(base * factor);
    return { neto: base, impuesto, conImpuesto: redondear(base + impuesto), tasa: porcentaje };
}

/**
 * Margen contra el costo. Se compara siempre contra el **neto** (sin impuesto):
 * el IVA no es dinero de la tienda, es dinero del Estado en tránsito, y
 * contarlo como ingreso inflaría el margen.
 *
 * @returns {{ ganancia: number, porcentaje: number|null }}
 */
export function calcularMargen(neto, costo) {
    const costoNumero = redondear(costo);

    if (costoNumero <= 0) {
        return { ganancia: 0, porcentaje: null };
    }

    const ganancia = redondear(aNumero(neto) - costoNumero);

    return {
        ganancia,
        porcentaje: Math.round((ganancia / costoNumero) * 1000) / 10,
    };
}

export { SIMBOLO };

/** Importe tecleado → centavos enteros, para sumar y multiplicar sin error de float. */
export function aCentavos(valor) {
    return Math.round(aNumero(valor) * 100);
}
