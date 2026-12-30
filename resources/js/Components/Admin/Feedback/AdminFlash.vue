<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Toast breve para los mensajes flash del admin (`page.props.flash`). Se auto-oculta.
 * Montado una vez en AdminLayout.
 */
const page = usePage();

const mensaje = ref(null);
let temporizador = null;

const flash = computed(() => page.props.flash ?? {});

watch(
    () => [flash.value.success, flash.value.error],
    ([success, error]) => {
        const texto = error ?? success;
        if (!texto) return;
        mensaje.value = { texto, tono: error ? 'danger' : 'success' };
        clearTimeout(temporizador);
        temporizador = setTimeout(() => { mensaje.value = null; }, 4000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="mensaje"
            class="fixed bottom-4 right-4 z-[60] flex items-center gap-2 rounded-admin-lg border px-4 py-2.5 text-[13px] shadow-lg font-admin"
            :class="mensaje.tono === 'danger'
                ? 'border-admin-danger/30 bg-admin-danger-soft text-admin-danger'
                : 'border-admin-success/30 bg-admin-success-soft text-admin-success'"
            role="status"
        >
            <AdminFontIcon :name="mensaje.tono === 'danger' ? 'alertTriangle' : 'check'" :size="15" />
            <span class="text-admin-text">{{ mensaje.texto }}</span>
            <button type="button" class="ml-1 text-admin-text-muted hover:text-admin-text" aria-label="Cerrar" @click="mensaje = null">
                <AdminFontIcon name="x" :size="14" />
            </button>
        </div>
    </Transition>
</template>
