<script setup>
import { computed } from 'vue';

/**
 * Badge de estado del admin. El color nunca es el único indicador: siempre
 * acompaña al texto (regla de accesibilidad del panel).
 *
 * Pasa `tone` explícito, o `status` (string del dominio) para que el mapa
 * compartido resuelva el tono.
 */
const props = defineProps({
    tone: { type: String, default: null },
    status: { type: String, default: null },
    dot: { type: Boolean, default: true },
});

// Mapa único estado -> tono, reutilizado por pedidos, facturas y productos.
const statusToneMap = {
    // Productos
    Publicado: 'success', Borrador: 'neutral', Archivado: 'neutral',
    // Stock / pedidos
    Pagado: 'success', Pendiente: 'warning', Preparando: 'info', Confirmado: 'info',
    Enviado: 'primary', Entregado: 'success', Cancelado: 'danger', Reembolsado: 'neutral',
    // Facturas
    Pagada: 'success', Enviada: 'info', Vencida: 'danger', Parcial: 'warning',
    'Parcialmente pagada': 'warning',
};

// Clases literales (Tailwind no puede ver nombres construidos dinámicamente).
const toneClass = {
    neutral: 'badge-admin-neutral',
    primary: 'badge-admin-primary',
    success: 'badge-admin-success',
    warning: 'badge-admin-warning',
    danger: 'badge-admin-danger',
    info: 'badge-admin-info',
};

const resolvedClass = computed(
    () => toneClass[props.tone ?? statusToneMap[props.status]] ?? toneClass.neutral,
);
</script>

<template>
    <span class="badge-admin" :class="resolvedClass">
        <span v-if="dot" class="badge-admin-dot" />
        <slot>{{ status }}</slot>
    </span>
</template>
