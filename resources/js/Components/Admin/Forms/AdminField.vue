<script setup>
import { useSlots } from 'vue';

/**
 * Campo de formulario del admin: label + control (slot) + hint + error, con el
 * espaciado y las clases estándar. Evita repetir el mismo bloque en cada input.
 */
defineProps({
    label: { type: String, default: null },
    for: { type: String, default: null },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    required: { type: Boolean, default: false },
});

const slots = useSlots();
</script>

<template>
    <div class="field-admin">
        <div v-if="label && slots.accion" class="mp-admin-field-cabecera">
            <label :for="$props.for" class="label-admin">
                {{ label }}<span v-if="required" class="text-admin-danger"> *</span>
            </label>
            <slot name="accion" />
        </div>
        <label v-else-if="label" :for="$props.for" class="label-admin">
            {{ label }}<span v-if="required" class="text-admin-danger"> *</span>
        </label>
        <slot />
        <p v-if="slots.hint || hint" class="hint-admin"><slot name="hint">{{ hint }}</slot></p>
        <p v-if="error" class="error-admin">{{ error }}</p>
    </div>
</template>
