<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useAdminNavigation } from '@/Composables/useAdminNavigation.js';

/**
 * Barra de pestañas del hub al que pertenece la página actual (Contenido, Marketing,
 * Clasificación…). La dibuja `AdminLayout` sobre el contenido, así que ninguna página
 * la declara: basta con que su ruta sea pestaña de un hub en `adminNavigation.js`.
 *
 * Se oculta si el rol sólo ve una pestaña (el enlace del sidebar ya lo lleva ahí) y en
 * las páginas que no pertenecen a ningún hub. Las pestañas «Pronto» quedan atenuadas.
 */
const { hub } = useAdminNavigation();

const visible = computed(() => hub.value !== null && hub.value.tabs.length > 1);
</script>

<template>
    <nav v-if="visible" class="mp-admin-hub-tabs" :aria-label="`Secciones de ${hub.label}`">
        <template v-for="tab in hub.tabs" :key="tab.nodeKey">
            <Link
                v-if="tab.href"
                :href="tab.href"
                class="mp-admin-hub-tab"
                :class="{ 'mp-admin-hub-tab-active': tab.active }"
                :aria-current="tab.active ? 'page' : undefined"
            >
                {{ tab.label }}
            </Link>
            <span v-else class="mp-admin-hub-tab mp-admin-hub-tab-soon" aria-disabled="true">
                {{ tab.label }}
                <span class="badge-admin badge-admin-neutral !px-1.5 !py-0 text-[9px]">Pronto</span>
            </span>
        </template>
    </nav>
</template>
