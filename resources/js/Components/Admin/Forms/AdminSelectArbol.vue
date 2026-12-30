<script setup>
import { computed, nextTick, ref, useId, watch } from 'vue';
import { onClickOutside } from '@vueuse/core';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Selector con buscador para listas en árbol (categorías): UN solo control que se
 * abre en un desplegable con el buscador arriba y el árbol debajo, en vez de un
 * `<select>` más uno o dos controles de filtro al lado.
 *
 * Las opciones llegan en orden de árbol (pre-orden) con su `nivel`, así que el
 * contexto de cada una se lee de la propia lista, sin recorrer nada más. Al buscar
 * se muestran las que coinciden MÁS sus ancestros (atenuados), para que cada
 * resultado se lea dentro de su rama: hay nombres repetidos («Calzas», «Medias»)
 * que sólo se distinguen por a qué rama pertenecen. Los ancestros también se pueden
 * elegir.
 *
 * Es un combobox accesible: el botón abre un `listbox`; el buscador lleva el foco
 * y navega con ↑ ↓ Inicio Fin, Enter elige y Esc cierra devolviendo el foco. Enter
 * nunca envía el formulario que lo contiene.
 */
const props = defineProps({
    modelValue: { type: [Number, String], default: null },
    /** [{ value, label, nivel }] en orden de árbol. */
    options: { type: Array, required: true },
    /** `id` del botón: es el que enfoca el `<label for>` del campo. */
    id: { type: String, default: null },
    /** Texto de la opción que representa «nada elegido». */
    vacioLabel: { type: String, default: 'Sin selección' },
    buscarPlaceholder: { type: String, default: 'Buscar…' },
    sinResultadosLabel: { type: String, default: 'Sin resultados.' },
});

const emit = defineEmits(['update:modelValue']);

const idBase = props.id ?? useId();
const idLista = `${idBase}-lista`;
const idOpcion = (indice) => `${idBase}-opcion-${indice}`;

const abierto = ref(false);
const busqueda = ref('');
const activo = ref(0);
const raiz = ref(null);
const boton = ref(null);
const buscador = ref(null);

onClickOutside(raiz, () => cerrar());

/** Sin tildes ni mayúsculas: «bebe» tiene que encontrar «Bebé». */
function normalizar(texto) {
    return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

const termino = computed(() => normalizar(busqueda.value.trim()));

/**
 * Filas del desplegable. Sin búsqueda: todas. Con búsqueda: coincidencias +
 * ancestros. Los ancestros de una fila se buscan hacia atrás en el orden de
 * árbol: el primero con un nivel menor es su padre, y así hasta la raíz.
 */
const filas = computed(() => {
    const todas = props.options;

    if (termino.value === '') {
        return todas.map((opcion) => ({ ...opcion, coincide: false, contexto: false }));
    }

    const coincide = todas.map((opcion) => normalizar(opcion.label).includes(termino.value));
    const conservar = new Set();

    todas.forEach((opcion, indice) => {
        if (!coincide[indice]) return;

        conservar.add(indice);

        let nivel = opcion.nivel;
        for (let j = indice - 1; j >= 0 && nivel > 0; j--) {
            if (todas[j].nivel < nivel) {
                conservar.add(j);
                nivel = todas[j].nivel;
            }
        }
    });

    return todas.flatMap((opcion, indice) =>
        conservar.has(indice) ? [{ ...opcion, coincide: coincide[indice], contexto: !coincide[indice] }] : [],
    );
});

const coincidencias = computed(() => filas.value.filter((fila) => fila.coincide).length);

/** Lo navegable: «nada elegido» (sólo sin búsqueda) y las filas. */
const items = computed(() => [
    ...(termino.value === '' ? [{ value: null, label: props.vacioLabel, nivel: 0, vacio: true }] : []),
    ...filas.value,
]);

const seleccionada = computed(() => props.options.find((opcion) => opcion.value === props.modelValue) ?? null);

/** «Femenino › Ropa › Sport» de la elegida: distingue «Calzas» repetidas en el botón. */
const rutaDeSeleccion = computed(() => {
    const indice = props.options.findIndex((opcion) => opcion.value === props.modelValue);

    if (indice <= 0) return '';

    const ruta = [];
    let nivel = props.options[indice].nivel;

    for (let j = indice - 1; j >= 0 && nivel > 0; j--) {
        if (props.options[j].nivel < nivel) {
            ruta.unshift(props.options[j].label);
            nivel = props.options[j].nivel;
        }
    }

    return ruta.join(' › ');
});

/** Parte de la etiqueta que coincide, para resaltarla. Sólo si el largo se conserva. */
function partes(fila) {
    if (!fila.coincide) return [{ texto: fila.label, resalte: false }];

    const normalizada = normalizar(fila.label);
    const inicio = normalizada.indexOf(termino.value);

    if (normalizada.length !== fila.label.length || inicio === -1) return [{ texto: fila.label, resalte: false }];

    const fin = inicio + termino.value.length;

    return [
        { texto: fila.label.slice(0, inicio), resalte: false },
        { texto: fila.label.slice(inicio, fin), resalte: true },
        { texto: fila.label.slice(fin), resalte: false },
    ].filter((parte) => parte.texto !== '');
}

/** Al escribir, la fila activa pasa a la primera coincidencia (o a la primera fila). */
watch(busqueda, () => {
    const primera = items.value.findIndex((fila) => fila.coincide);
    activo.value = primera === -1 ? 0 : primera;
});

async function abrir() {
    if (abierto.value) return;

    busqueda.value = '';
    abierto.value = true;
    activo.value = Math.max(0, items.value.findIndex((fila) => fila.value === props.modelValue));

    await nextTick();
    buscador.value?.focus();
    asegurarVisible();
}

function cerrar(devolverFoco = false) {
    abierto.value = false;

    if (devolverFoco) boton.value?.focus();
}

function alternar() {
    abierto.value ? cerrar() : abrir();
}

function elegir(fila) {
    if (!fila) return;

    emit('update:modelValue', fila.value);
    cerrar(true);
}

function mover(paso) {
    const total = items.value.length;

    if (total === 0) return;

    activo.value = (activo.value + paso + total) % total;
    asegurarVisible();
}

function irA(indice) {
    activo.value = Math.min(items.value.length - 1, Math.max(0, indice));
    asegurarVisible();
}

/** Sólo con teclado: con el ratón la fila ya está a la vista y no debe saltar. */
function asegurarVisible() {
    nextTick(() => document.getElementById(idOpcion(activo.value))?.scrollIntoView({ block: 'nearest' }));
}
</script>

<template>
    <div ref="raiz" class="mp-admin-select">
        <button
            :id="idBase"
            ref="boton"
            type="button"
            class="mp-admin-select-boton"
            aria-haspopup="listbox"
            :aria-expanded="abierto"
            :aria-controls="idLista"
            @click="alternar"
            @keydown.down.prevent="abrir"
        >
            <span class="min-w-0 flex-1 truncate">
                <span :class="seleccionada ? 'text-admin-text' : 'text-admin-text-muted'">{{ seleccionada ? seleccionada.label : vacioLabel }}</span>
                <span v-if="rutaDeSeleccion" class="ml-1.5 text-xs text-admin-text-muted">· {{ rutaDeSeleccion }}</span>
            </span>
            <AdminFontIcon name="chevronDown" :size="16" class="shrink-0 text-admin-text-muted" />
        </button>

        <!-- Clases escritas completas: Vue las armaría desde `name` y Tailwind no las vería. -->
        <Transition
            enter-active-class="mp-admin-select-enter-active"
            leave-active-class="mp-admin-select-leave-active"
            enter-from-class="mp-admin-select-enter-from"
            leave-to-class="mp-admin-select-leave-to"
        >
            <div v-if="abierto" class="mp-admin-select-panel">
                <div class="mp-admin-select-buscar">
                    <AdminFontIcon name="search" :size="14" class="mp-admin-select-buscar-icono" />
                    <input
                        ref="buscador"
                        v-model="busqueda"
                        type="text"
                        class="input-admin mp-admin-select-buscar-campo"
                        :placeholder="buscarPlaceholder"
                        :aria-label="buscarPlaceholder"
                        autocomplete="off"
                        role="combobox"
                        aria-expanded="true"
                        :aria-controls="idLista"
                        :aria-activedescendant="items.length ? idOpcion(activo) : undefined"
                        @keydown.down.prevent="mover(1)"
                        @keydown.up.prevent="mover(-1)"
                        @keydown.home.prevent="irA(0)"
                        @keydown.end.prevent="irA(items.length - 1)"
                        @keydown.enter.prevent="elegir(items[activo])"
                        @keydown.esc.prevent.stop="cerrar(true)"
                        @keydown.tab="cerrar()"
                    />
                </div>

                <ul :id="idLista" class="mp-admin-select-lista" role="listbox" :aria-label="buscarPlaceholder">
                    <li
                        v-for="(fila, indice) in items"
                        :id="idOpcion(indice)"
                        :key="fila.vacio ? 'vacio' : fila.value"
                        role="option"
                        class="mp-admin-select-opcion"
                        :class="{
                            'mp-admin-select-opcion-activa': indice === activo,
                            'mp-admin-select-opcion-seleccionada': fila.value === modelValue,
                            'mp-admin-select-opcion-contexto': fila.contexto,
                            'mp-admin-select-opcion-vacia': fila.vacio,
                            'mp-admin-select-opcion-raiz': fila.nivel === 0 && !fila.vacio,
                        }"
                        :aria-selected="fila.value === modelValue"
                        @click="elegir(fila)"
                        @mousemove="activo = indice"
                    >
                        <span
                            v-for="nivel in fila.nivel"
                            :key="nivel"
                            class="mp-admin-select-guia"
                            :class="{ 'mp-admin-select-guia-final': nivel === fila.nivel }"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1 truncate">
                            <span
                                v-for="(parte, clave) in partes(fila)"
                                :key="clave"
                                :class="{ 'mp-admin-select-resalte': parte.resalte }"
                            >{{ parte.texto }}</span>
                        </span>
                        <AdminFontIcon v-if="fila.value === modelValue" name="check" :size="14" class="shrink-0" />
                    </li>
                </ul>

                <p v-if="termino !== ''" class="mp-admin-select-pie" role="status">
                    {{ coincidencias === 0
                        ? sinResultadosLabel
                        : `${coincidencias} ${coincidencias === 1 ? 'coincidencia' : 'coincidencias'}.` }}
                </p>
            </div>
        </Transition>
    </div>
</template>
