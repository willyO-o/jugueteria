<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Editor de texto enriquecido mínimo para las descripciones del catálogo.
 *
 * Es un `contenteditable` con barra de herramientas, sin librería externa: el
 * proyecto no añade dependencias sin aprobación y una descripción de producto
 * sólo necesita negrita, cursiva, listas, subtítulos y enlaces. Un editor
 * completo (TipTap, Quill) pesaría más que el resto del panel.
 *
 * `document.execCommand` está marcado como obsoleto pero sigue siendo lo único
 * que implementan todos los navegadores para esto; no hay sustituto estándar.
 *
 * **El HTML que sale de aquí no es de fiar.** Se sanea en el servidor con
 * `App\Support\SanitizaHtml` antes de guardar: el front nunca es la frontera de
 * seguridad. Al pegar se limpia a texto plano para no arrastrar la basura de
 * Word/Google Docs.
 */
const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    placeholder: { type: String, default: 'Escribe aquí…' },
    /** Aviso (no bloqueo) al pasarse: el límite real lo pone la validación. */
    maxCaracteres: { type: Number, default: 5000 },
});

const emit = defineEmits(['update:modelValue']);

const editor = ref(null);
const enfocado = ref(false);

const HERRAMIENTAS = [
    { comando: 'bold', icono: 'bold', titulo: 'Negrita (Ctrl+B)' },
    { comando: 'italic', icono: 'italic', titulo: 'Cursiva (Ctrl+I)' },
    { comando: 'underline', icono: 'underline', titulo: 'Subrayado (Ctrl+U)' },
    { separador: true },
    { comando: 'formatBlock', valor: 'h3', icono: 'formatHeader', titulo: 'Subtítulo' },
    { comando: 'formatBlock', valor: 'p', icono: 'formatParagraph', titulo: 'Párrafo' },
    { separador: true },
    { comando: 'insertUnorderedList', icono: 'listBulleted', titulo: 'Lista con viñetas' },
    { comando: 'insertOrderedList', icono: 'listNumbered', titulo: 'Lista numerada' },
    { separador: true },
    { comando: 'enlace', icono: 'link', titulo: 'Insertar enlace' },
    { comando: 'removeFormat', icono: 'formatClear', titulo: 'Quitar formato' },
];

/** Texto sin etiquetas: lo que de verdad cuenta para el operador. */
const caracteres = computed(() => {
    const div = document.createElement('div');
    div.innerHTML = props.modelValue ?? '';
    return (div.textContent ?? '').trim().length;
});

const vacio = computed(() => caracteres.value === 0);
const excedido = computed(() => caracteres.value > props.maxCaracteres);

function sincronizarDesdeProp() {
    // Sólo se reescribe el DOM cuando el valor viene de fuera (carga inicial,
    // restaurar borrador). Hacerlo mientras se escribe movería el cursor al
    // principio en cada tecla.
    if (editor.value && editor.value.innerHTML !== (props.modelValue ?? '')) {
        editor.value.innerHTML = props.modelValue ?? '';
    }
}

onMounted(sincronizarDesdeProp);

watch(
    () => props.modelValue,
    () => {
        if (!enfocado.value) sincronizarDesdeProp();
    },
);

function emitir() {
    emit('update:modelValue', editor.value?.innerHTML ?? '');
}

function ejecutar(herramienta) {
    if (herramienta.separador) return;

    editor.value?.focus();

    if (herramienta.comando === 'enlace') {
        const url = window.prompt('Dirección del enlace (https://…)');
        if (url) document.execCommand('createLink', false, url);
        emitir();
        return;
    }

    document.execCommand(herramienta.comando, false, herramienta.valor ?? null);
    emitir();
}

/** Pegar siempre como texto plano: nada de estilos en línea de Word. */
function onPaste(evento) {
    evento.preventDefault();
    const texto = evento.clipboardData?.getData('text/plain') ?? '';
    document.execCommand('insertText', false, texto);
    emitir();
}
</script>

<template>
    <div class="field-admin">
        <span v-if="label" class="label-admin">{{ label }}</span>

        <div class="mp-admin-editor" :class="{ 'mp-admin-editor-error': error }">
            <div class="mp-admin-editor-toolbar" role="toolbar" :aria-label="`Formato de ${label ?? 'texto'}`">
                <template v-for="(herramienta, i) in HERRAMIENTAS" :key="i">
                    <span v-if="herramienta.separador" class="mp-admin-editor-sep" aria-hidden="true" />
                    <button
                        v-else
                        type="button"
                        class="mp-admin-editor-btn"
                        :title="herramienta.titulo"
                        :aria-label="herramienta.titulo"
                        @mousedown.prevent
                        @click="ejecutar(herramienta)"
                    >
                        <AdminFontIcon :name="herramienta.icono" :size="15" />
                    </button>
                </template>
            </div>

            <div class="relative">
                <div
                    ref="editor"
                    class="mp-admin-editor-body"
                    contenteditable="true"
                    role="textbox"
                    aria-multiline="true"
                    :aria-label="label ?? 'Descripción'"
                    @input="emitir"
                    @blur="enfocado = false"
                    @focus="enfocado = true"
                    @paste="onPaste"
                />
                <p v-if="vacio" class="mp-admin-editor-placeholder" aria-hidden="true">{{ placeholder }}</p>
            </div>
        </div>

        <div class="mt-1 flex items-start justify-between gap-3">
            <p v-if="hint" class="hint-admin">{{ hint }}</p>
            <span v-else />
            <span
                class="shrink-0 text-xs tabular-nums"
                :class="excedido ? 'text-admin-danger' : 'text-admin-text-muted'"
            >
                {{ caracteres }} / {{ maxCaracteres }}
            </span>
        </div>

        <p v-if="error" class="error-admin">{{ error }}</p>
    </div>
</template>
