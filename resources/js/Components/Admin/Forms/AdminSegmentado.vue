<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Control segmentado: elegir UNA de pocas opciones en línea (2–4), sin abrir un desplegable. Es un `radiogroup`
 * accesible: flechas izquierda/derecha cambian la opción, como en cualquier grupo de radios.
 *
 * @example <AdminSegmentado v-model="formato" etiqueta="Papel" :opciones="[{ value: 'carta', label: 'Carta', icono: 'fileOutline' }]" />
 */
const modelo = defineModel({ type: [String, Number], default: null });

const props = defineProps({
    // [{ value, label, icono? }]
    opciones: { type: Array, required: true },
    etiqueta: { type: String, required: true },
});

function mover(desde, paso) {
    const total = props.opciones.length;
    const siguiente = props.opciones[(desde + paso + total) % total];
    modelo.value = siguiente.value;
}

function alTeclear(evento, indice) {
    if (evento.key === 'ArrowRight' || evento.key === 'ArrowDown') {
        evento.preventDefault();
        mover(indice, 1);
        evento.currentTarget.parentElement?.children[(indice + 1) % props.opciones.length]?.focus();
    } else if (evento.key === 'ArrowLeft' || evento.key === 'ArrowUp') {
        evento.preventDefault();
        mover(indice, -1);
        evento.currentTarget.parentElement?.children[(indice - 1 + props.opciones.length) % props.opciones.length]?.focus();
    }
}
</script>

<template>
    <div class="mp-admin-segmentado" role="radiogroup" :aria-label="etiqueta">
        <button
            v-for="(opcion, indice) in opciones"
            :key="opcion.value"
            type="button"
            role="radio"
            class="mp-admin-segmentado-opcion"
            :class="{ 'mp-admin-segmentado-opcion-activa': modelo === opcion.value }"
            :aria-checked="modelo === opcion.value"
            :tabindex="modelo === opcion.value ? 0 : -1"
            @click="modelo = opcion.value"
            @keydown="alTeclear($event, indice)"
        >
            <AdminFontIcon v-if="opcion.icono" :name="opcion.icono" :size="14" />
            {{ opcion.label }}
        </button>
    </div>
</template>
