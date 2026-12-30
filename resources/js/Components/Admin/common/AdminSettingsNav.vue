<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

/**
 * Riel de secciones de Configuración (lateral en escritorio, fila con scroll en móvil).
 * Lo comparten las pestañas de empresa (`AdminSettingsShell`) y las pantallas hermanas
 * de Medios de pago y Envíos por zona, que traen del servidor la misma lista `tabs`
 * (`PestanasConfiguracion`): [{ key, label, grupo, href, active }].
 */
const props = defineProps({
    tabs: { type: Array, required: true },
});

// Agrupa conservando el orden en que llegan.
const grupos = computed(() => {
    const porGrupo = new Map();

    for (const tab of props.tabs) {
        if (!porGrupo.has(tab.grupo)) {
            porGrupo.set(tab.grupo, []);
        }
        porGrupo.get(tab.grupo).push(tab);
    }

    return [...porGrupo].map(([label, tabs]) => ({ label, tabs }));
});
</script>

<template>
    <nav class="settings-tabs" aria-label="Secciones de configuración">
        <template v-for="grupo in grupos" :key="grupo.label">
            <p class="settings-tabs-group">{{ grupo.label }}</p>
            <Link
                v-for="tab in grupo.tabs"
                :key="tab.key"
                :href="tab.href"
                class="mp-admin-nav-item whitespace-nowrap"
                :class="{ 'mp-admin-nav-item-active': tab.active }"
                :aria-current="tab.active ? 'page' : undefined"
            >
                {{ tab.label }}
            </Link>
        </template>
    </nav>
</template>
