<script setup>
import { ref, watch } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Lista editable de correos (repeater). `v-model` = array de strings; hacia afuera
 * emite siempre la lista limpia (sin vacíos ni espacios). Para las listas de
 * notificación de `empresa` (pedido / stock).
 */
const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    label: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    addLabel: { type: String, default: 'Agregar correo' },
});

const emit = defineEmits(['update:modelValue']);

const limpiar = (lista) => lista.map((s) => s.trim()).filter((s) => s !== '');

// Copia de trabajo local: puede tener filas vacías mientras se edita.
const filas = ref(props.modelValue.length ? [...props.modelValue] : ['']);

watch(filas, (v) => emit('update:modelValue', limpiar(v)), { deep: true });

// Sincroniza cambios externos (p. ej. form.reset()).
watch(() => props.modelValue, (v) => {
    if (JSON.stringify(limpiar(v)) !== JSON.stringify(limpiar(filas.value))) {
        filas.value = v.length ? [...v] : [''];
    }
});

function agregar() {
    filas.value.push('');
}

function quitar(i) {
    filas.value.splice(i, 1);
    if (filas.value.length === 0) {
        filas.value.push('');
    }
}
</script>

<template>
    <div class="field-admin">
        <span v-if="label" class="label-admin">{{ label }}</span>

        <div class="space-y-2">
            <div v-for="(correo, i) in filas" :key="i" class="flex items-center gap-2">
                <input v-model="filas[i]" type="email" class="input-admin" placeholder="correo@ejemplo.bo" />
                <button
                    type="button"
                    class="mp-admin-icon-btn h-8 w-8 shrink-0"
                    aria-label="Quitar correo"
                    @click="quitar(i)"
                >
                    <AdminFontIcon name="x" :size="15" />
                </button>
            </div>
        </div>

        <button type="button" class="btn-admin btn-admin-ghost btn-admin-sm mt-1 self-start" @click="agregar">
            <AdminFontIcon name="plus" :size="14" />
            {{ addLabel }}
        </button>

        <p v-if="hint" class="hint-admin">{{ hint }}</p>
        <p v-if="error" class="error-admin">{{ error }}</p>
    </div>
</template>
