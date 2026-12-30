<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useResizeObserver } from '@vueuse/core';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import {
    CENTRO_BOLIVIA,
    CENTROS_DEPARTAMENTO,
    LIMITES_BOLIVIA,
    aNumero,
    dentroDeBolivia,
    redondearCoordenada,
} from '@/Utils/bolivia.js';

/**
 * Selector de ubicación en un mapa Leaflet (OpenStreetMap): clic o arrastre del pin para
 * fijar latitud y longitud, búsqueda de direcciones en Bolivia y «usar mi ubicación».
 *
 * No guarda nada por sí solo: recibe `latitud`/`longitud` (los valores del formulario) y avisa
 * con `cambiar` ({ lat, lng } o `null` al quitar). Es la ÚNICA vía para fijar la ubicación: el
 * formulario no tiene campos de latitud/longitud editables. Sin ratón, la alternativa es la
 * búsqueda de direcciones (Enter) y «Usar mi ubicación», ambas operables con el teclado; el
 * mapa admite flechas y +/− para desplazarlo y acercarlo.
 *
 * Leaflet se descarga en el primer uso (import dinámico): no pesa en el resto del admin.
 * Sólo se aceptan puntos dentro de Bolivia, el mismo rectángulo que valida el servidor.
 */
const props = defineProps({
    latitud: { type: [String, Number], default: '' },
    longitud: { type: [String, Number], default: '' },
    // Valor del enum `Departamento`: centra el mapa mientras no haya un punto elegido.
    departamento: { type: String, default: '' },
    // Texto con el que buscar si la persona no escribe nada (p. ej. «dirección, ciudad»).
    consulta: { type: String, default: '' },
    // Mensaje de validación del servidor: se muestra bajo el mapa y lo marca en rojo.
    error: { type: String, default: '' },
    // Radio en metros de un área alrededor del punto: se dibuja como un
    // círculo que sigue al pin. Sin radio, no se dibuja nada.
    radio: { type: [Number, String], default: null },
});

const emit = defineEmits(['cambiar']);

const TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATRIBUCION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>';
const ZOOM_PUNTO = 17;

const contenedor = ref(null);
const estado = ref('cargando'); // cargando | listo | error
// Punto elegido (o `null`): alimenta el pin, la lectura de coordenadas y los botones.
const punto = ref(null);
const tieneMarcador = computed(() => punto.value !== null);
const aviso = ref('');

const texto = ref('');
const resultados = ref([]);
const sinResultados = ref(false);
const buscando = ref(false);
const localizando = ref(false);

// Objetos de Leaflet: fuera de la reactividad de Vue a propósito (son grandes y mutables).
let L = null;
let mapa = null;
let marcador = null;
let circulo = null;
let ultimoValido = null;
let temporizadorAviso = null;
let busquedaVigente = 0;

// --- Utilidades ---------------------------------------------------------------

function reduceMovimiento() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

function avisar(mensaje) {
    aviso.value = mensaje;
    clearTimeout(temporizadorAviso);
    temporizadorAviso = setTimeout(() => { aviso.value = ''; }, 6000);
}

function limpiarAviso() {
    clearTimeout(temporizadorAviso);
    aviso.value = '';
}

function iguales(latlng, lat, lng) {
    return redondearCoordenada(latlng.lat) === redondearCoordenada(lat)
        && redondearCoordenada(latlng.lng) === redondearCoordenada(lng);
}

/** Mueve la vista; sin animación si la persona pidió reducir el movimiento. */
function enfocar(lat, lng, zoom) {
    if (!mapa) return;

    if (reduceMovimiento()) {
        mapa.setView([lat, lng], zoom, { animate: false });
    } else {
        mapa.flyTo([lat, lng], zoom, { duration: 0.6 });
    }
}

// --- Marcador -----------------------------------------------------------------

/** Pin dibujado (SVG en línea, color del admin): sin imágenes que el empaquetador tenga que resolver. */
function crearIcono() {
    return L.divIcon({
        className: 'mp-admin-mapa-pin-caja',
        html: '<span class="mp-admin-mapa-pin"><svg viewBox="0 0 32 40" width="32" height="40" aria-hidden="true">'
            + '<path d="M16 0C7.16 0 0 7.16 0 16c0 11.2 16 24 16 24s16-12.8 16-24C32 7.16 24.84 0 16 0Z" fill="currentColor"/>'
            + '<circle cx="16" cy="16" r="6" fill="#fff"/></svg></span>',
        iconSize: [32, 40],
        iconAnchor: [16, 40],
    });
}

function alzarPin(alzado) {
    marcador?.getElement()?.querySelector('.mp-admin-mapa-pin')
        ?.classList.toggle('mp-admin-mapa-pin-alzado', alzado);
}

function ponerMarcador(lat, lng) {
    if (marcador) {
        marcador.setLatLng([lat, lng]);
    } else {
        marcador = L.marker([lat, lng], {
            icon: crearIcono(),
            draggable: true,
            keyboard: true,
            title: 'Ubicación',
            alt: 'Ubicación',
        }).addTo(mapa);

        marcador.on('dragstart', () => alzarPin(true));
        marcador.on('drag', () => circulo?.setLatLng(marcador.getLatLng()));
        marcador.on('dragend', () => {
            alzarPin(false);
            const { lat: nuevaLat, lng: nuevaLng } = marcador.getLatLng();
            confirmar(nuevaLat, nuevaLng);
        });
    }

    ultimoValido = { lat, lng };
    punto.value = { lat, lng };
    dibujarRadio();
}

/** El círculo del área (prop `radio`) alrededor del pin, con el color primario del tema. */
function dibujarRadio() {
    if (!mapa) return;

    const radio = aNumero(props.radio);

    if (!punto.value || radio === null || radio <= 0) {
        circulo?.remove();
        circulo = null;

        return;
    }

    const centro = [punto.value.lat, punto.value.lng];

    if (circulo) {
        circulo.setLatLng(centro).setRadius(radio);

        return;
    }

    const triplete = getComputedStyle(document.documentElement).getPropertyValue('--admin-primary').trim();
    const tono = triplete ? `rgb(${triplete})` : 'currentColor';
    circulo = L.circle(centro, { radius: radio, color: tono, weight: 2, dashArray: '6 6', fillColor: tono, fillOpacity: 0.1, interactive: false }).addTo(mapa);
}

watch(() => props.radio, dibujarRadio);

function quitarMarcador() {
    if (marcador) {
        marcador.remove();
        marcador = null;
    }
    ultimoValido = null;
    punto.value = null;
    dibujarRadio();
}

/** Fija el punto elegido por la persona (clic, arrastre, resultado, GPS) y avisa al formulario. */
function confirmar(lat, lng, { zoom = null } = {}) {
    if (!dentroDeBolivia(lat, lng)) {
        avisar('Ese punto queda fuera de Bolivia. Elige un lugar dentro del país.');
        // Un arrastre que se pasó de frontera vuelve a donde estaba.
        if (marcador && ultimoValido) marcador.setLatLng([ultimoValido.lat, ultimoValido.lng]);

        return;
    }

    limpiarAviso();
    ponerMarcador(lat, lng);
    if (zoom !== null) enfocar(lat, lng, zoom);

    emit('cambiar', { lat: redondearCoordenada(lat), lng: redondearCoordenada(lng) });
}

function quitar() {
    quitarMarcador();
    limpiarAviso();
    emit('cambiar', null);
}

// --- Sincronía con los campos del formulario ----------------------------------

/** El formulario cambió (se abrió el modal, se restableció…): el pin sigue a los valores. */
function sincronizar() {
    if (!mapa) return;

    const lat = aNumero(props.latitud);
    const lng = aNumero(props.longitud);

    if (lat === null && lng === null) {
        quitarMarcador();

        return;
    }

    // Incompleto o fuera de Bolivia (datos viejos): el pin se queda; el servidor ya señala el error.
    if (lat === null || lng === null || !dentroDeBolivia(lat, lng)) return;
    if (marcador && iguales(marcador.getLatLng(), lat, lng)) return;

    ponerMarcador(lat, lng);
    if (!mapa.getBounds().contains([lat, lng])) enfocar(lat, lng, Math.max(mapa.getZoom(), 15));
}

watch(() => [props.latitud, props.longitud], sincronizar);

watch(() => props.departamento, (departamento) => {
    const centro = CENTROS_DEPARTAMENTO[departamento];
    // Con un punto ya elegido el mapa no se mueve: pesa más lo que la persona marcó.
    if (!mapa || marcador || !centro) return;

    enfocar(centro.lat, centro.lng, centro.zoom);
});

// --- Búsqueda de direcciones (Nominatim / OpenStreetMap) -----------------------

function cerrarResultados() {
    resultados.value = [];
    sinResultados.value = false;
}

/** Esc cierra la lista de resultados; sin lista, deja pasar el Esc para que cierre el modal. */
function alPulsarEsc(evento) {
    if (!resultados.value.length && !sinResultados.value) return;

    evento.stopPropagation();
    cerrarResultados();
}

async function buscar() {
    const consulta = texto.value.trim() || props.consulta.trim();

    if (consulta === '') {
        avisar('Escribe una dirección o el nombre de un lugar para buscarlo.');

        return;
    }

    const turno = ++busquedaVigente;
    buscando.value = true;
    cerrarResultados();
    limpiarAviso();

    try {
        const url = new URL('https://nominatim.openstreetmap.org/search');
        url.search = new URLSearchParams({
            q: consulta,
            format: 'jsonv2',
            countrycodes: 'bo',
            limit: '5',
            'accept-language': 'es',
        }).toString();

        const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);

        const datos = await respuesta.json();
        // Una búsqueda más nueva ya está en curso: ésta llegó tarde.
        if (turno !== busquedaVigente) return;

        resultados.value = datos
            .map((d) => ({ id: d.place_id, nombre: d.display_name, lat: Number(d.lat), lng: Number(d.lon) }))
            .filter((d) => dentroDeBolivia(d.lat, d.lng));
        sinResultados.value = resultados.value.length === 0;
    } catch {
        if (turno === busquedaVigente) {
            avisar('No se pudo buscar ahora. Revisa tu conexión o marca el punto directamente en el mapa.');
        }
    } finally {
        if (turno === busquedaVigente) buscando.value = false;
    }
}

function elegirResultado(resultado) {
    cerrarResultados();
    confirmar(resultado.lat, resultado.lng, { zoom: ZOOM_PUNTO });
}

// --- «Usar mi ubicación» ------------------------------------------------------

function usarMiUbicacion() {
    if (!navigator.geolocation) {
        avisar('Este navegador no permite obtener tu ubicación. Marca el punto en el mapa.');

        return;
    }

    localizando.value = true;
    limpiarAviso();

    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            localizando.value = false;
            confirmar(coords.latitude, coords.longitude, { zoom: ZOOM_PUNTO });
        },
        (error) => {
            localizando.value = false;
            avisar(error.code === error.PERMISSION_DENIED
                ? 'No hay permiso para usar tu ubicación. Actívalo en el navegador o marca el punto en el mapa.'
                : 'No se pudo obtener tu ubicación. Marca el punto directamente en el mapa.');
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
    );
}

// --- Ciclo de vida --------------------------------------------------------------

function crearMapa() {
    const lat = aNumero(props.latitud);
    const lng = aNumero(props.longitud);
    const hayPunto = lat !== null && lng !== null && dentroDeBolivia(lat, lng);
    const centro = hayPunto
        ? { lat, lng, zoom: ZOOM_PUNTO }
        : (CENTROS_DEPARTAMENTO[props.departamento] ?? CENTRO_BOLIVIA);

    mapa = L.map(contenedor.value, {
        center: [centro.lat, centro.lng],
        zoom: centro.zoom,
        minZoom: 5,
        maxBounds: L.latLngBounds(
            [LIMITES_BOLIVIA.latitud[0], LIMITES_BOLIVIA.longitud[0]],
            [LIMITES_BOLIVIA.latitud[1], LIMITES_BOLIVIA.longitud[1]],
        ).pad(0.25),
        maxBoundsViscosity: 0.9,
        // La rueda haría zoom en el mapa en lugar de desplazar el modal: sólo con el mapa enfocado.
        scrollWheelZoom: false,
    });

    L.tileLayer(TILES, { maxZoom: 19, attribution: ATRIBUCION }).addTo(mapa);

    mapa.on('focus', () => mapa.scrollWheelZoom.enable());
    mapa.on('blur', () => mapa.scrollWheelZoom.disable());
    mapa.on('click', (evento) => confirmar(evento.latlng.lat, evento.latlng.lng));

    if (hayPunto) ponerMarcador(lat, lng);
}

onMounted(async () => {
    try {
        const [modulo] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
        L = modulo.default ?? modulo;
    } catch {
        estado.value = 'error';

        return;
    }

    // El modal se cerró mientras se descargaba Leaflet.
    if (!contenedor.value) return;

    crearMapa();
    estado.value = 'listo';
    await nextTick();
    mapa.invalidateSize();
});

// El modal aparece con un fundido y el mapa puede montarse antes de tener su tamaño final.
useResizeObserver(contenedor, () => mapa?.invalidateSize());

onBeforeUnmount(() => {
    clearTimeout(temporizadorAviso);
    busquedaVigente++;
    mapa?.remove();
    mapa = null;
    marcador = null;
    circulo = null;
});
</script>

<template>
    <div class="space-y-2">
        <!-- Búsqueda: no es un autocompletado (el servicio gratuito lo prohíbe), se pide con Enter o «Buscar». -->
        <div class="flex gap-2">
            <div class="relative min-w-0 flex-1">
                <AdminFontIcon
                    name="search"
                    :size="15"
                    class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-admin-text-muted"
                />
                <input
                    v-model="texto"
                    type="search"
                    class="input-admin w-full pl-8"
                    :placeholder="consulta ? `Buscar en el mapa · ${consulta}` : 'Buscar una dirección o lugar…'"
                    aria-label="Buscar una dirección o lugar en el mapa"
                    autocomplete="off"
                    @keydown.enter.prevent="buscar"
                    @keydown.esc="alPulsarEsc"
                />
            </div>
            <button
                type="button"
                class="btn-admin btn-admin-secondary shrink-0"
                :disabled="buscando"
                @click="buscar"
            >
                {{ buscando ? 'Buscando…' : 'Buscar' }}
            </button>
            <button
                type="button"
                class="btn-admin btn-admin-secondary shrink-0 px-2.5"
                :disabled="localizando"
                title="Usar mi ubicación actual"
                aria-label="Usar mi ubicación actual"
                @click="usarMiUbicacion"
            >
                <AdminFontIcon :name="localizando ? 'loading' : 'crosshairs'" :size="16" :class="{ 'animate-spin': localizando }" />
            </button>
        </div>

        <ul v-if="resultados.length" class="mp-admin-mapa-resultados" aria-label="Resultados de la búsqueda">
            <li v-for="resultado in resultados" :key="resultado.id">
                <button type="button" class="mp-admin-mapa-resultado" @click="elegirResultado(resultado)">
                    <AdminFontIcon name="mapPin" :size="15" class="mt-0.5 shrink-0 text-admin-text-muted" />
                    <span>{{ resultado.nombre }}</span>
                </button>
            </li>
        </ul>
        <p v-else-if="sinResultados" class="hint-admin">
            No encontramos ese lugar. Prueba con menos datos (calle y ciudad) o marca el punto en el mapa.
        </p>

        <!-- Mapa. El contenedor siempre existe (Leaflet lo necesita); los estados se dibujan encima. -->
        <div class="relative isolate">
            <div
                ref="contenedor"
                class="mp-admin-mapa"
                :class="{ 'mp-admin-mapa-invalido': error }"
                role="application"
                aria-label="Mapa para marcar la ubicación. Haz clic para colocar el punto y arrástralo para afinarlo. Sin ratón, usa la búsqueda de direcciones o el botón de mi ubicación."
            />

            <div
                v-if="estado === 'cargando'"
                class="absolute inset-0 z-[1000] flex animate-pulse items-center justify-center rounded-admin bg-admin-surface-alt text-xs text-admin-text-muted"
            >
                Cargando el mapa…
            </div>
            <div
                v-else-if="estado === 'error'"
                class="absolute inset-0 z-[1000] flex flex-col items-center justify-center gap-1 rounded-admin border border-admin-border bg-admin-surface-alt px-6 text-center"
            >
                <AdminFontIcon name="alertTriangle" :size="18" class="text-admin-warning" />
                <p class="text-[13px] font-medium text-admin-text">No se pudo cargar el mapa</p>
                <p class="text-xs text-admin-text-secondary">
                    Revisa tu conexión. Mientras tanto puedes escribir la latitud y la longitud a mano.
                </p>
            </div>
            <p
                v-else-if="!tieneMarcador"
                class="pointer-events-none absolute bottom-3 left-3 z-[1000] flex items-center gap-1.5 rounded-admin bg-admin-surface px-2.5 py-1.5 text-xs text-admin-text-secondary shadow-md"
            >
                <AdminFontIcon name="mapPin" :size="14" class="text-admin-primary" />
                Haz clic para marcar la ubicación
            </p>
        </div>

        <p v-if="error" class="error-admin !mt-0" role="alert">{{ error }}</p>

        <div class="flex min-h-[1.75rem] items-center justify-between gap-3">
            <p v-if="aviso" class="hint-admin-warning !mt-0" role="status">
                <AdminFontIcon name="alertTriangle" :size="14" class="shrink-0" />
                {{ aviso }}
            </p>
            <p v-else class="hint-admin !mt-0">
                <template v-if="punto">
                    <span class="tabular-nums text-admin-text-secondary">{{ punto.lat.toFixed(6) }}, {{ punto.lng.toFixed(6) }}</span>
                    · Arrastra el pin para afinar.
                </template>
                <template v-else>Busca la dirección o haz clic en el mapa.</template>
            </p>
            <button
                v-if="tieneMarcador"
                type="button"
                class="btn-admin btn-admin-ghost shrink-0"
                @click="quitar"
            >
                <AdminFontIcon name="x" :size="14" />
                Quitar ubicación
            </button>
        </div>
    </div>
</template>
