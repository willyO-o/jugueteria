<script setup>
import { computed } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Barra de filtros de listado. Soporta selects (y por extensión otros tipos).
 * `mode="auto"` aplica al cambiar; `mode="manual"` muestra Aplicar/Limpiar
 * para queries costosas. La página traduce el estado a query params de la URL.
 *
 * fields: [{ key, label, options: [{value,label}], placeholder? }]
 */
const props = defineProps({
    fields: { type: Array, required: true },
    modelValue: { type: Object, required: true },
    mode: { type: String, default: 'auto' },
});

const emit = defineEmits(['update:modelValue', 'apply', 'clear']);

const hasActive = computed(() => props.fields.some((f) => props.modelValue[f.key]));

function setValue(key, value) {
    const next = { ...props.modelValue, [key]: value };
    emit('update:modelValue', next);
    if (props.mode === 'auto') emit('apply', next);
}

function clearAll() {
    const cleared = { ...props.modelValue };
    props.fields.forEach((f) => { cleared[f.key] = ''; });
    emit('update:modelValue', cleared);
    emit('clear', cleared);
}
</script>

<template>
    <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:flex-wrap lg:items-end">
        <div v-for="field in fields" :key="field.key" class="min-w-[9rem] flex-1 lg:max-w-[12rem]">
            <label :for="`filter-${field.key}`" class="label-admin">{{ field.label }}</label>
            <select
                :id="`filter-${field.key}`"
                class="input-admin"
                :value="modelValue[field.key]"
                @change="setValue(field.key, $event.target.value)"
            >
                <option value="">{{ field.placeholder || 'Todos' }}</option>
                <option v-for="opt in field.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button
                v-if="mode === 'manual'"
                type="button"
                class="btn-admin btn-admin-primary"
                @click="emit('apply', modelValue)"
            >
                Aplicar filtros
            </button>
            <button
                v-if="hasActive"
                type="button"
                class="btn-admin btn-admin-ghost"
                @click="clearAll"
            >
                <AdminFontIcon name="x" :size="14" />
                Limpiar
            </button>
        </div>
    </div>
</template>
