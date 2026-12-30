<script setup>
import { onBeforeUnmount, ref } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Galería de fotos ordenable. Cada elemento es `{ clave, url, id? , archivo? }`: con `id` ya está guardada, con
 * `archivo` es nueva. La primera es la portada.
 */
const modelo = defineModel({ type: Array, required: true });

const props = defineProps({
    maximo: { type: Number, default: 10 },
    error: { type: String, default: null },
});

const MAXIMO_MB = 8;
const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
const entrada = ref(null);
const encima = ref(false);
const aviso = ref(null);
const arrastrada = ref(null);
const urls = [];

onBeforeUnmount(() => urls.forEach((url) => URL.revokeObjectURL(url)));

function agregar(archivos) {
    aviso.value = null;
    const validos = Array.from(archivos).filter((a) => TIPOS.includes(a.type) && a.size <= MAXIMO_MB * 1024 * 1024);
    const libres = props.maximo - modelo.value.length;

    if (validos.length < archivos.length) aviso.value = `Sólo se aceptan JPG, PNG o WEBP de hasta ${MAXIMO_MB} MB.`;
    if (validos.length > libres) aviso.value = `Máximo ${props.maximo} fotos por producto.`;

    modelo.value = [
        ...modelo.value,
        ...validos.slice(0, libres).map((archivo) => {
            const url = URL.createObjectURL(archivo);
            urls.push(url);
            return { clave: url, url, archivo };
        }),
    ];
}

function alElegir(evento) {
    agregar(evento.target.files);
    evento.target.value = '';
}

function alSoltar(evento) {
    encima.value = false;
    if (evento.dataTransfer.files.length) agregar(evento.dataTransfer.files);
}

function mover(desde, hasta) {
    if (desde === null || hasta < 0 || hasta >= modelo.value.length || desde === hasta) return;
    const lista = [...modelo.value];
    lista.splice(hasta, 0, lista.splice(desde, 1)[0]);
    modelo.value = lista;
}

const quitar = (indice) => {
    modelo.value = modelo.value.filter((_, i) => i !== indice);
};
</script>

<template>
    <div>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" @dragover.prevent="encima = true" @dragleave="encima = false" @drop.prevent="alSoltar">
            <li
                v-for="(foto, indice) in modelo"
                :key="foto.clave"
                draggable="true"
                class="relative cursor-grab overflow-hidden rounded-admin-lg border border-admin-border bg-white"
                @dragstart="arrastrada = indice"
                @dragend="arrastrada = null"
                @drop.stop.prevent="mover(arrastrada, indice)"
                @dragover.prevent
            >
                <img :src="foto.url" :alt="`Foto ${indice + 1}`" class="aspect-square w-full object-contain" />
                <span v-if="indice === 0" class="badge-admin badge-admin-primary absolute left-2 top-2">Portada</span>
                <div class="flex items-center justify-between border-t border-admin-border bg-admin-surface px-1 py-1">
                    <button type="button" class="mp-admin-icon-btn h-8 w-8 disabled:opacity-30" :disabled="indice === 0" :aria-label="`Mover foto ${indice + 1} antes`" @click="mover(indice, indice - 1)">
                        <AdminFontIcon name="chevronLeft" :size="16" />
                    </button>
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" :aria-label="`Quitar foto ${indice + 1}`" @click="quitar(indice)">
                        <AdminFontIcon name="trash" :size="15" />
                    </button>
                    <button type="button" class="mp-admin-icon-btn h-8 w-8 disabled:opacity-30" :disabled="indice === modelo.length - 1" :aria-label="`Mover foto ${indice + 1} después`" @click="mover(indice, indice + 1)">
                        <AdminFontIcon name="chevronRight" :size="16" />
                    </button>
                </div>
            </li>
            <li v-if="modelo.length < maximo">
                <button
                    type="button"
                    class="flex aspect-square w-full flex-col items-center justify-center gap-1 rounded-admin-lg border border-dashed border-admin-border bg-admin-surface-alt p-3 text-center text-[13px] font-medium text-admin-text hover:border-admin-primary"
                    :class="{ 'border-admin-primary': encima }"
                    @click="entrada.click()"
                >
                    <AdminFontIcon name="image" :size="22" class="text-admin-text-muted" />
                    Agregar fotos
                    <span class="text-xs font-normal text-admin-text-muted">o suéltalas aquí</span>
                </button>
            </li>
        </ul>
        <input ref="entrada" type="file" multiple :accept="TIPOS.join(',')" class="hidden" @change="alElegir" />
        <p v-if="aviso || error" class="error-admin">{{ error ?? aviso }}</p>
        <p v-else class="hint-admin">La primera foto es la portada. Arrástralas o usa las flechas para ordenarlas.</p>
    </div>
</template>
