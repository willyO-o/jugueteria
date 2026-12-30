<script setup>
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminSettingsNav from '@/Components/Admin/common/AdminSettingsNav.vue';
import { usePermisos } from '@/Composables/usePermisos.js';

/**
 * Envoltorio de las pantallas de Configuración: encabezado + riel de secciones
 * (`AdminSettingsNav`) + tarjeta con el formulario y una barra de guardado pegajosa.
 * Cada pestaña sólo aporta sus `<AdminFormSection>` en el slot.
 */
defineProps({
    tabs: { type: Array, required: true },
    title: { type: String, default: 'Configuración' },
    subtitle: { type: String, default: null },
    dirty: { type: Boolean, default: false },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['guardar', 'descartar']);

// Todas las pantallas de Configuración son del módulo `configuracion`: quien sólo puede verlas no ve la barra de
// guardado (el servidor rechazaría igual el guardado, ver `#[Middleware('permiso:configuracion')]`).
const { puedeGestionar } = usePermisos();
</script>

<template>
    <AdminPageHeader :title="title" :subtitle="subtitle" :breadcrumbs="[{ label: 'Sistema' }, { label: 'Configuración' }]" />

    <div class="settings-layout">
        <AdminSettingsNav :tabs="tabs" />

        <AdminCard>
            <form @submit.prevent="emit('guardar')">
                <div class="divide-y divide-admin-border">
                    <slot />
                </div>

                <p v-if="!puedeGestionar('configuracion')" class="settings-savebar text-xs text-admin-text-muted">
                    Sólo lectura: tu rol puede ver la configuración, pero no cambiarla.
                </p>
                <div v-else class="settings-savebar">
                    <span v-if="dirty" class="settings-savebar-dirty">Cambios sin guardar</span>
                    <button
                        type="button"
                        class="btn-admin btn-admin-ghost"
                        :disabled="!dirty || processing"
                        @click="emit('descartar')"
                    >
                        Descartar
                    </button>
                    <button type="submit" class="btn-admin btn-admin-primary" :disabled="!dirty || processing">
                        {{ processing ? 'Guardando…' : 'Guardar cambios' }}
                    </button>
                </div>
            </form>
        </AdminCard>
    </div>
</template>
