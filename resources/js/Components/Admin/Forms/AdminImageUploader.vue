<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Selector de imagen del admin: click o arrastrar/soltar, previsualización y
 * botón para quitar. No recorta ni procesa — sólo entrega el `File` al formulario.
 * `currentUrl` muestra la imagen ya guardada (modo edición) mientras no se elija
 * una nueva. Estilos en `resources/css/admin.css` (`.mp-admin-uploader*`).
 */
const props = defineProps({
    modelValue: { type: [File, null], default: null },
    currentUrl: { type: String, default: null },
    label: { type: String, required: true },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    accept: { type: String, default: 'image/jpeg,image/png,image/webp' },
    required: { type: Boolean, default: false },
    // Sólo informa; el límite real lo valida el servidor.
    maximoMb: { type: Number, default: 5 },
    // Permite quitar la imagen ya guardada (emite `remove`); sólo para campos opcionales.
    removable: { type: Boolean, default: false },
    // `landscape` (16:9, por defecto) o `portrait` (9:16) — para previsualizar
    // bien las imágenes verticales (p. ej. el banner de móvil).
    orientation: { type: String, default: 'landscape' },
});

const emit = defineEmits(['update:modelValue', 'remove']);

const input = ref(null);
const dragOver = ref(false);
const objectUrl = ref(null);

watch(
    () => props.modelValue,
    (file) => {
        if (objectUrl.value) {
            URL.revokeObjectURL(objectUrl.value);
            objectUrl.value = null;
        }
        if (file instanceof File) {
            objectUrl.value = URL.createObjectURL(file);
        }
    },
);

onBeforeUnmount(() => {
    if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
});

const previewUrl = computed(() => objectUrl.value ?? props.currentUrl);
const tieneArchivoNuevo = computed(() => props.modelValue instanceof File);
const puedeQuitar = computed(() => tieneArchivoNuevo.value || (props.currentUrl && props.removable));

const fileMeta = computed(() => {
    if (!(props.modelValue instanceof File)) return null;
    const kb = props.modelValue.size / 1024;
    const size = kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${Math.round(kb)} KB`;
    return `${props.modelValue.name} · ${size}`;
});

function pick() {
    input.value?.click();
}

function onFile(event) {
    const file = event.target.files?.[0] ?? null;
    emit('update:modelValue', file);
}

function onDrop(event) {
    dragOver.value = false;
    const file = event.dataTransfer?.files?.[0] ?? null;
    if (file) emit('update:modelValue', file);
}

function clear() {
    if (tieneArchivoNuevo.value) {
        // Descarta el archivo recién elegido; vuelve a la imagen guardada (si hay).
        emit('update:modelValue', null);
    } else if (props.currentUrl && props.removable) {
        // Pide quitar la imagen ya guardada.
        emit('remove');
    }
    if (input.value) input.value.value = '';
}
</script>

<template>
    <div>
        <span class="label-admin">{{ label }} <span v-if="required" class="text-admin-danger">*</span></span>

        <div
            class="mp-admin-uploader"
            :class="{
                'mp-admin-uploader-drag': dragOver,
                'mp-admin-uploader-error': error,
                'mp-admin-uploader-portrait': orientation === 'portrait',
            }"
            role="button"
            tabindex="0"
            @click="pick"
            @keydown.enter.prevent="pick"
            @keydown.space.prevent="pick"
            @dragover.prevent="dragOver = true"
            @dragleave.prevent="dragOver = false"
            @drop.prevent="onDrop"
        >
            <template v-if="previewUrl">
                <img :src="previewUrl" :alt="label" class="mp-admin-uploader-preview" />
                <button
                    v-if="puedeQuitar"
                    type="button"
                    class="mp-admin-uploader-remove"
                    aria-label="Quitar imagen"
                    @click.stop="clear"
                >
                    <AdminFontIcon name="x" :size="14" />
                </button>
            </template>

            <div v-else class="mp-admin-uploader-empty">
                <AdminFontIcon name="image" :size="22" />
                <p class="text-[13px] font-medium text-admin-text">Arrastra una imagen o haz clic</p>
                <p class="text-xs text-admin-text-muted">JPG, PNG o WEBP · máximo {{ maximoMb }} MB</p>
            </div>

            <input ref="input" type="file" :accept="accept" class="hidden" @change="onFile" />
        </div>

        <p v-if="fileMeta" class="hint-admin truncate">{{ fileMeta }}</p>
        <p v-else-if="hint" class="hint-admin">{{ hint }}</p>
        <p v-if="error" class="error-admin">{{ error }}</p>
    </div>
</template>
