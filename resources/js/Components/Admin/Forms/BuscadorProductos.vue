<script setup>
import { ref } from 'vue';
import { onClickOutside } from '@vueuse/core';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import { formatoBob } from '@/Utils/dinero.js';

/**
 * Buscador de productos de ventas y compras: por nombre, código o lector de código de barras (el lector escribe y
 * manda Enter: si hay un solo resultado, entra directo). Emite `elegir` con el producto.
 */
const props = defineProps({
    /** Nombre de la ruta que responde la lista en JSON. */
    ruta: { type: String, required: true },
    id: { type: String, default: 'buscador-productos' },
    /** En ventas un producto agotado se muestra pero no se puede elegir. */
    exigeStock: { type: Boolean, default: false },
});

const emit = defineEmits(['elegir']);

const texto = ref('');
const resultados = ref([]);
const abierto = ref(false);
const cargando = ref(false);
const fallo = ref(false);
const activo = ref(0);
const raiz = ref(null);
let espera = null;
let peticion = null;

onClickOutside(raiz, () => {
    abierto.value = false;
});

async function buscar() {
    clearTimeout(espera);
    peticion?.abort();

    if (texto.value.trim() === '') {
        resultados.value = [];
        abierto.value = false;
        return;
    }

    const control = new AbortController();
    peticion = control;
    cargando.value = true;
    fallo.value = false;

    try {
        const respuesta = await fetch(route(props.ruta, { buscar: texto.value.trim() }), { headers: { Accept: 'application/json' }, signal: control.signal });
        if (!respuesta.ok) throw new Error(String(respuesta.status));
        resultados.value = await respuesta.json();
        activo.value = 0;
    } catch (error) {
        if (error.name === 'AbortError') return;
        resultados.value = [];
        fallo.value = true;
    }

    cargando.value = false;
    abierto.value = true;
}

function alEscribir() {
    clearTimeout(espera);
    espera = setTimeout(buscar, 250);
}

const bloqueado = (producto) => props.exigeStock && producto.stock <= 0;

function elegir(producto) {
    if (!producto || bloqueado(producto)) return;
    emit('elegir', producto);
    texto.value = '';
    resultados.value = [];
    abierto.value = false;
}

async function alDarEnter() {
    if (abierto.value && resultados.value.length) {
        elegir(resultados.value[activo.value]);
        return;
    }
    await buscar();
    if (resultados.value.length === 1) elegir(resultados.value[0]);
}

function mover(paso) {
    if (resultados.value.length) activo.value = (activo.value + paso + resultados.value.length) % resultados.value.length;
}
</script>

<template>
    <div ref="raiz" class="relative">
        <label :for="id" class="label-admin">Agregar producto</label>
        <div class="relative">
            <AdminFontIcon name="barcodeScan" :size="16" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-admin-text-muted" />
            <input
                :id="id"
                v-model="texto"
                type="search"
                class="input-admin pl-9"
                placeholder="Nombre, código o código de barras…"
                autocomplete="off"
                role="combobox"
                :aria-expanded="abierto"
                :aria-controls="`${id}-lista`"
                @input="alEscribir"
                @focus="abierto = resultados.length > 0"
                @keydown.enter.prevent="alDarEnter"
                @keydown.down.prevent="mover(1)"
                @keydown.up.prevent="mover(-1)"
                @keydown.esc="abierto = false"
            />
        </div>
        <ul v-if="abierto" :id="`${id}-lista`" role="listbox" class="absolute z-30 mt-1 max-h-80 w-full overflow-y-auto rounded-admin-lg border border-admin-border bg-admin-surface p-1 shadow-lg">
            <li v-if="!resultados.length && !cargando" class="px-3 py-3 text-[13px] text-admin-text-muted">
                {{ fallo ? 'No se pudo buscar. Revisa tu conexión e inténtalo de nuevo.' : 'Ningún producto coincide.' }}
            </li>
            <li
                v-for="(producto, indice) in resultados"
                :key="producto.id"
                role="option"
                :aria-selected="indice === activo"
                :aria-disabled="bloqueado(producto)"
                class="flex items-center gap-3 rounded-admin px-2 py-1.5"
                :class="[indice === activo ? 'bg-admin-surface-alt' : '', bloqueado(producto) ? 'cursor-not-allowed opacity-50' : 'cursor-pointer']"
                @mousemove="activo = indice"
                @click="elegir(producto)"
            >
                <AdminMiniatura :src="producto.imagenUrl" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[13px] font-medium text-admin-text">{{ producto.nombre }}</span>
                    <span class="text-xs text-admin-text-muted">{{ producto.codigo }} · {{ producto.stock > 0 ? `Stock ${producto.stock}` : 'Agotado' }}</span>
                </span>
                <span class="text-[13px] font-medium text-admin-text">{{ formatoBob(producto.costo ?? producto.precio) }}</span>
            </li>
        </ul>
    </div>
</template>
