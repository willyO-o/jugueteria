<script setup>
/** Filtro desplegable de los listados, con «Todos» como opción vacía. */
const modelo = defineModel({ type: [String, Number], default: '' });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    // [{ value, label }]
    opciones: { type: Array, required: true },
    todos: { type: String, default: 'Todos' },
});
</script>

<template>
    <div class="min-w-[9rem]">
        <label :for="id" class="label-admin">{{ label }}</label>
        <select :id="id" v-model="modelo" class="input-admin">
            <option value="">{{ todos }}</option>
            <option v-for="opcion in opciones" :key="opcion.value" :value="opcion.value">{{ opcion.label }}</option>
        </select>
    </div>
</template>
