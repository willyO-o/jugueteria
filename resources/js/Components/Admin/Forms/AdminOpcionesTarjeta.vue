<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Elegir una opción entre pocas cuando cada una necesita mostrarse y explicarse (no sólo nombrarse): tarjetas con un
 * dibujo opcional (slot `#muestra`, recibe la opción), título y descripción. Son radios nativos, así que el teclado y
 * los lectores de pantalla funcionan como en cualquier grupo de radios.
 *
 * @example
 * <AdminOpcionesTarjeta v-model="form.formato" nombre="formato" :opciones="opciones">
 *     <template #muestra="{ opcion }">…</template>
 * </AdminOpcionesTarjeta>
 */
const modelo = defineModel({ type: [String, Number], default: null });

defineProps({
    // [{ value, label, descripcion? }]
    opciones: { type: Array, required: true },
    // `name` de los radios: único en la página.
    nombre: { type: String, required: true },
    etiqueta: { type: String, default: null },
});
</script>

<template>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" :aria-label="etiqueta ?? undefined">
        <label
            v-for="opcion in opciones"
            :key="opcion.value"
            class="mp-admin-opcion-tarjeta"
            :class="{ 'mp-admin-opcion-tarjeta-activa': modelo === opcion.value }"
        >
            <input v-model="modelo" type="radio" class="sr-only" :name="nombre" :value="opcion.value" />
            <span class="mp-admin-opcion-tarjeta-marca" aria-hidden="true">
                <AdminFontIcon v-if="modelo === opcion.value" name="check" :size="12" />
            </span>
            <slot name="muestra" :opcion="opcion" />
            <span class="pr-6">
                <span class="block text-[13px] font-semibold text-admin-text">{{ opcion.label }}</span>
                <span v-if="opcion.descripcion" class="mt-0.5 block text-[12px] leading-relaxed text-admin-text-secondary">{{ opcion.descripcion }}</span>
            </span>
        </label>
    </div>
</template>
