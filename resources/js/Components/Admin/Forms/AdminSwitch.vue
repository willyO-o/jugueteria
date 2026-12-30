<script setup>
/**
 * Interruptor on/off accesible (`role="switch"`). Fila con texto a la izquierda
 * y el toggle a la derecha. Clases en `admin-components.css` (`.switch-admin`).
 */
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, required: true },
    description: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

function toggle() {
    if (!props.disabled) {
        emit('update:modelValue', !props.modelValue);
    }
}
</script>

<template>
    <div class="switch-row-admin">
        <div class="min-w-0">
            <p class="text-[13px] font-medium text-admin-text">{{ label }}</p>
            <p v-if="description" class="mt-0.5 text-xs text-admin-text-secondary">{{ description }}</p>
        </div>
        <button
            type="button"
            role="switch"
            class="switch-admin"
            :aria-checked="modelValue ? 'true' : 'false'"
            :aria-label="label"
            :disabled="disabled"
            @click="toggle"
        >
            <span class="switch-admin-thumb" />
        </button>
    </div>
</template>
