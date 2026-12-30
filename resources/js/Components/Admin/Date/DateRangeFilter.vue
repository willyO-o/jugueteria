<script setup>
/**
 * Filtro de rango de fechas del admin: un solo control (no dos `<input type="date">` sueltos)
 * que abre un desplegable con atajos en español (Todo el período, Hoy, Ayer, Esta semana, Este
 * mes, Mes anterior, Últimos 3/6 meses, Este año, Año pasado — ver `Utils/rangosDeFecha.js`) y
 * un último ítem «Rango personalizado» que revela el calendario de `@vuepic/vue-datepicker`
 * (modo `inline`, sin su propio input/menú flotante) SOLO cuando hace falta elegir fechas a
 * mano. El botón, la lista y el panel son 100% del admin (mismas clases `mp-admin-menu-*` /
 * `mp-admin-select-*` que el resto de desplegables) — la librería sólo aporta la grilla de
 * días una vez dentro, así que el tema claro/oscuro y la posición del panel no dependen de su
 * mecánica interna de popup (que fue la causa de los bugs anteriores: export con nombre en vez
 * de `default`, y el `locale` como string en vez del objeto `Locale` de `date-fns`).
 *
 * Expone dos v-model en formato 'YYYY-MM-DD' (sólo fecha, sin horas) — el mismo formato que
 * esperan los filtros `desde`/`hasta` del backend (`FiltroDeFechas`).
 *
 * Uso:
 *   <DateRangeFilter v-model:fecha-desde="desde" v-model:fecha-hasta="hasta" />
 */
import { computed, defineAsyncComponent, ref } from 'vue';
import { onClickOutside } from '@vueuse/core';
// Dependencia transitiva de @vuepic/vue-datepicker (no está en package.json de la app):
// la trae la librería para formatear fechas y expone sus locales bajo este subpath. El prop
// `locale` de la librería exige este objeto `Locale` — un string ('es') rompe su render interno.
import { es as localeEs } from 'date-fns/locale';
import { rangosRapidos } from '@/Utils/rangosDeFecha.js';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

// Carga perezosa (JS + CSS) — mismo patrón que leaflet/MDI/ApexCharts en este proyecto: sólo se
// pide cuando el usuario entra a «Rango personalizado», ni siquiera al abrir el desplegable.
const VueDatePicker = defineAsyncComponent(async () => {
    // v14 exporta el componente con nombre (`VueDatePicker`), no como `default`.
    const [modulo] = await Promise.all([import('@vuepic/vue-datepicker'), import('@vuepic/vue-datepicker/dist/main.css')]);
    return modulo.VueDatePicker;
});

const props = defineProps({
    fechaDesde: { type: String, default: '' }, // 'YYYY-MM-DD' o ''
    fechaHasta: { type: String, default: '' },
    id: { type: String, default: 'date-range-filter' },
    label: { type: String, default: 'Fecha' },
    placeholder: { type: String, default: 'Todo el período' },
});

const emit = defineEmits(['update:fechaDesde', 'update:fechaHasta']);

const rangos = rangosRapidos();

const abierto = ref(false);
const vista = ref('lista'); // 'lista' | 'personalizado'
const rangoPersonalizado = ref(null);
const raiz = ref(null);
const boton = ref(null);

onClickOutside(raiz, () => cerrar());

const hayFiltro = computed(() => Boolean(props.fechaDesde && props.fechaHasta));

/** Atajo activo (si el rango actual coincide con uno) — resalta la fila y nombra el botón. */
const presetActivo = computed(() => rangos.find((r) => r.desde === props.fechaDesde && r.hasta === props.fechaHasta) ?? null);

function formatCorto(ymd) {
    const [anio, mes, dia] = ymd.split('-');

    return `${dia}/${mes}/${anio}`;
}

const etiquetaBoton = computed(() => {
    if (presetActivo.value) return presetActivo.value.label;
    if (hayFiltro.value) return `${formatCorto(props.fechaDesde)} - ${formatCorto(props.fechaHasta)}`;

    return props.placeholder;
});

/** Al abrir: si ya hay un rango a mano (no un atajo), entra directo a editarlo. */
function abrir() {
    if (abierto.value) return;

    vista.value = hayFiltro.value && !presetActivo.value ? 'personalizado' : 'lista';
    rangoPersonalizado.value = hayFiltro.value ? [props.fechaDesde, props.fechaHasta] : null;
    abierto.value = true;
}

function cerrar(devolverFoco = false) {
    abierto.value = false;

    if (devolverFoco) boton.value?.focus();
}

function alternar() {
    abierto.value ? cerrar() : abrir();
}

function elegirPreset(rango) {
    emit('update:fechaDesde', rango.desde);
    emit('update:fechaHasta', rango.hasta);
    cerrar(true);
}

function limpiar() {
    emit('update:fechaDesde', '');
    emit('update:fechaHasta', '');
    cerrar(true);
}

function irAPersonalizado() {
    vista.value = 'personalizado';
    rangoPersonalizado.value = hayFiltro.value ? [props.fechaDesde, props.fechaHasta] : null;
}

function volverALista() {
    vista.value = 'lista';
}

/** Con `auto-apply` el segundo click ya trae el rango completo: se emite y se cierra solo. */
function onCambioPersonalizado(valor) {
    const [desde, hasta] = valor ?? [null, null];

    rangoPersonalizado.value = valor;
    if (!desde || !hasta) return;

    emit('update:fechaDesde', desde);
    emit('update:fechaHasta', hasta);
    cerrar(true);
}
</script>

<template>
    <div ref="raiz" class="relative">
        <label v-if="label" :for="id" class="label-admin">{{ label }}</label>

        <button
            :id="id"
            ref="boton"
            type="button"
            class="mp-admin-select-boton"
            aria-haspopup="menu"
            :aria-expanded="abierto"
            @click="alternar"
        >
            <AdminFontIcon name="calendarRange" :size="15" class="shrink-0 text-admin-text-muted" />
            <span class="min-w-0 flex-1 truncate" :class="hayFiltro ? 'text-admin-text' : 'text-admin-text-muted'">
                {{ etiquetaBoton }}
            </span>
            <span
                v-if="hayFiltro"
                role="button"
                tabindex="0"
                class="mp-admin-icon-btn h-6 w-6 shrink-0"
                aria-label="Quitar el rango de fechas"
                @click.stop="limpiar"
                @keydown.enter.stop="limpiar"
                @keydown.space.stop.prevent="limpiar"
            >
                <AdminFontIcon name="x" :size="13" />
            </span>
            <AdminFontIcon v-else name="chevronDown" :size="16" class="shrink-0 text-admin-text-muted" />
        </button>

        <Transition
            enter-active-class="mp-admin-select-enter-active"
            leave-active-class="mp-admin-select-leave-active"
            enter-from-class="mp-admin-select-enter-from"
            leave-to-class="mp-admin-select-leave-to"
        >
            <div v-if="abierto" class="mp-admin-date-menu" :class="vista === 'lista' ? 'w-56' : 'w-auto'" @keydown.esc.stop="cerrar(true)">
                <ul v-if="vista === 'lista'" role="menu" :aria-label="label || 'Fecha'">
                    <li role="none">
                        <button
                            type="button"
                            role="menuitem"
                            class="mp-admin-menu-item"
                            :class="{ 'mp-admin-date-opcion-activa': !hayFiltro }"
                            @click="limpiar"
                        >
                            <span>Todo el período</span>
                            <AdminFontIcon v-if="!hayFiltro" name="check" :size="14" />
                        </button>
                    </li>
                    <li v-for="rango in rangos" :key="rango.clave" role="none">
                        <button
                            type="button"
                            role="menuitem"
                            class="mp-admin-menu-item"
                            :class="{ 'mp-admin-date-opcion-activa': presetActivo?.clave === rango.clave }"
                            @click="elegirPreset(rango)"
                        >
                            <span>{{ rango.label }}</span>
                            <AdminFontIcon v-if="presetActivo?.clave === rango.clave" name="check" :size="14" />
                        </button>
                    </li>
                    <li class="my-1 border-t border-admin-border" role="none" />
                    <li role="none">
                        <button
                            type="button"
                            role="menuitem"
                            class="mp-admin-menu-item"
                            :class="{ 'mp-admin-date-opcion-activa': hayFiltro && !presetActivo }"
                            @click="irAPersonalizado"
                        >
                            <span>Rango personalizado</span>
                            <AdminFontIcon name="chevronRight" :size="14" class="text-admin-text-muted" />
                        </button>
                    </li>
                </ul>

                <div v-else class="p-2">
                    <div class="mb-1 flex items-center gap-1.5 border-b border-admin-border pb-2">
                        <button type="button" class="mp-admin-icon-btn h-7 w-7" aria-label="Volver a los atajos" @click="volverALista">
                            <AdminFontIcon name="chevronLeft" :size="15" />
                        </button>
                        <span class="text-xs font-medium text-admin-text-secondary">Rango personalizado</span>
                    </div>
                    <VueDatePicker
                        v-model="rangoPersonalizado"
                        inline
                        range
                        multi-calendars
                        model-type="yyyy-MM-dd"
                        :locale="localeEs"
                        :week-start="1"
                        :day-names="['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá', 'Do']"
                        :time-config="{ enableTimePicker: false }"
                        :hide-offset-dates="true"
                        auto-apply
                        @update:model-value="onCambioPersonalizado"
                    >
                        <template #arrow-left>
                            <AdminFontIcon name="chevronLeft" :size="16" />
                        </template>
                        <template #arrow-right>
                            <AdminFontIcon name="chevronRight" :size="16" />
                        </template>
                    </VueDatePicker>
                </div>
            </div>
        </Transition>
    </div>
</template>
