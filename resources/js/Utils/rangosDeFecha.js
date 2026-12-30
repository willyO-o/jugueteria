/**
 * Presets de rango rápido para filtros de fecha (Hoy · Ayer · Esta semana · Este mes · Mes
 * anterior · Últimos 3 meses · Últimos 6 meses · Este año · Año pasado) — los consume
 * `DateRangeFilter.vue` como panel de atajos del calendario. En fecha LOCAL del navegador (no
 * UTC): tiene que coincidir con lo que el usuario ve, y con el formato `Y-m-d` que esperan los
 * filtros del backend.
 */

function aYmd(fecha) {
    const anio = fecha.getFullYear();
    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
    const dia = String(fecha.getDate()).padStart(2, '0');

    return `${anio}-${mes}-${dia}`;
}

function diasAntes(dias, base) {
    const fecha = new Date(base);
    fecha.setDate(fecha.getDate() - dias);

    return fecha;
}

function mesesAntes(meses, base) {
    const fecha = new Date(base);
    fecha.setMonth(fecha.getMonth() - meses);

    return fecha;
}

// Lunes de la semana de `base` (semana ISO, igual que `:week-start="1"` en DateRangeFilter).
function inicioDeSemana(base) {
    const fecha = new Date(base);
    const diaSemana = fecha.getDay(); // 0 = domingo … 6 = sábado
    const desplazamiento = diaSemana === 0 ? 6 : diaSemana - 1;
    fecha.setDate(fecha.getDate() - desplazamiento);

    return fecha;
}

/**
 * @returns {list<{clave: string, label: string, desde: string, hasta: string}>}
 */
export function rangosRapidos() {
    const hoy = new Date();
    const ayer = diasAntes(1, hoy);
    const inicioDeEstaSemana = inicioDeSemana(hoy);
    const inicioDeMes = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    const inicioDeMesAnterior = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1);
    const finDeMesAnterior = new Date(hoy.getFullYear(), hoy.getMonth(), 0);
    const inicioDeAnio = new Date(hoy.getFullYear(), 0, 1);
    const inicioDeAnioAnterior = new Date(hoy.getFullYear() - 1, 0, 1);
    const finDeAnioAnterior = new Date(hoy.getFullYear() - 1, 11, 31);

    return [
        { clave: 'hoy', label: 'Hoy', desde: aYmd(hoy), hasta: aYmd(hoy) },
        { clave: 'ayer', label: 'Ayer', desde: aYmd(ayer), hasta: aYmd(ayer) },
        { clave: 'semana', label: 'Esta semana', desde: aYmd(inicioDeEstaSemana), hasta: aYmd(hoy) },
        { clave: 'mes', label: 'Este mes', desde: aYmd(inicioDeMes), hasta: aYmd(hoy) },
        { clave: 'mes-anterior', label: 'Mes anterior', desde: aYmd(inicioDeMesAnterior), hasta: aYmd(finDeMesAnterior) },
        { clave: '3m', label: 'Últimos 3 meses', desde: aYmd(mesesAntes(3, hoy)), hasta: aYmd(hoy) },
        { clave: '6m', label: 'Últimos 6 meses', desde: aYmd(mesesAntes(6, hoy)), hasta: aYmd(hoy) },
        { clave: 'anio', label: 'Este año', desde: aYmd(inicioDeAnio), hasta: aYmd(hoy) },
        { clave: 'anio-anterior', label: 'Año pasado', desde: aYmd(inicioDeAnioAnterior), hasta: aYmd(finDeAnioAnterior) },
    ];
}
