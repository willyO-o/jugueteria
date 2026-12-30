<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Selector de imagen o video del admin: click o arrastrar/soltar, previsualización
 * (`<img>` o `<video muted>`) y botón para quitar. No procesa — sólo entrega el
 * `File` al formulario. `currentUrl` muestra el archivo ya guardado (modo edición).
 * Basado en `AdminImageUploader.vue`; estilos en `admin.css` (`.mp-admin-uploader*`).
 */
const props = defineProps({
    modelValue: { type: [File, null], default: null },
    currentUrl: { type: String, default: null },
    label: { type: String, required: true },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    accept: { type: String, default: 'image/jpeg,image/png,image/webp' },
    required: { type: Boolean, default: false },
    removable: { type: Boolean, default: false },
    orientation: { type: String, default: 'landscape' },
    /** `imagen` | `video` — fuerza el tipo de preview (si no, se infiere). */
    kind: { type: String, default: null },
    /** Duración (s) por encima de la cual se avisa (solo video). */
    maxDuration: { type: Number, default: 0 },
});

const emit = defineEmits(['update:modelValue', 'remove']);

const input = ref(null);
const dragOver = ref(false);
const objectUrl = ref(null);
const avisoDuracion = ref(null);

watch(
    () => props.modelValue,
    (file) => {
        if (objectUrl.value) {
            URL.revokeObjectURL(objectUrl.value);
            objectUrl.value = null;
        }
        avisoDuracion.value = null;
        if (file instanceof File) {
            objectUrl.value = URL.createObjectURL(file);
        }
    },
);

onBeforeUnmount(() => {
    if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
});

const previewUrl = computed(() => objectUrl.value ?? props.currentUrl);

function pareceVideo(valor) {
    if (valor instanceof File) return valor.type.startsWith('video/');
    return typeof valor === 'string' && /\.(mp4|webm|mov|m4v)(\?|$)/i.test(valor);
}

const esVideo = computed(() => {
    if (props.kind) return props.kind === 'video';
    return pareceVideo(props.modelValue) || (!props.modelValue && pareceVideo(props.currentUrl));
});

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

function onVideoMeta(event) {
    if (props.maxDuration > 0 && event.target.duration > props.maxDuration) {
        avisoDuracion.value = `El video dura ${Math.round(event.target.duration)} s. Recomendado: máximo ${props.maxDuration} s para no ralentizar la página.`;
    }
}

function clear() {
    if (tieneArchivoNuevo.value) {
        emit('update:modelValue', null);
    } else if (props.currentUrl && props.removable) {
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
                <video
                    v-if="esVideo"
                    :src="previewUrl"
                    class="mp-admin-uploader-preview"
                    muted
                    loop
                    autoplay
                    playsinline
                    @loadedmetadata="onVideoMeta"
                />
                <img v-else :src="previewUrl" :alt="label" class="mp-admin-uploader-preview" />
                <button
                    v-if="puedeQuitar"
                    type="button"
                    class="mp-admin-uploader-remove"
                    aria-label="Quitar archivo"
                    @click.stop="clear"
                >
                    <AdminFontIcon name="x" :size="14" />
                </button>
            </template>

            <div v-else class="mp-admin-uploader-empty">
                <AdminFontIcon :name="esVideo ? 'film' : 'image'" :size="22" />
                <p class="text-[13px] font-medium text-admin-text">Arrastra un archivo o haz clic</p>
                <p class="text-xs text-admin-text-muted">{{ hint || 'Imagen o video' }}</p>
            </div>

            <input ref="input" type="file" :accept="accept" class="hidden" @change="onFile" />
        </div>

        <p v-if="fileMeta" class="hint-admin truncate">{{ fileMeta }}</p>
        <p v-else-if="hint" class="hint-admin">{{ hint }}</p>
        <p v-if="avisoDuracion" class="hint-admin-warning">{{ avisoDuracion }}</p>
        <p v-if="error" class="error-admin">{{ error }}</p>
    </div>
</template>
