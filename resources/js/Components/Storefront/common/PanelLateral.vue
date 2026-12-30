<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import CloseButton from '@/Components/Storefront/common/CloseButton.vue';

/** Panel lateral para móvil (menú, filtros). Usa `<dialog>`: el navegador resuelve el foco, Escape y el fondo. */
const props = defineProps({
    titulo: { type: String, required: true },
    /** Al navegar se cierra; los filtros lo desactivan para poder elegir varios. */
    cerrarAlNavegar: { type: Boolean, default: true },
});
const abierto = defineModel({ type: Boolean, default: false });
const dialogo = ref(null);
let dejarDeEscuchar = null;

watch(abierto, (valor) => (valor ? dialogo.value?.showModal() : dialogo.value?.close()));
onMounted(() => {
    dejarDeEscuchar = router.on('navigate', () => {
        if (props.cerrarAlNavegar) abierto.value = false;
    });
});
onBeforeUnmount(() => dejarDeEscuchar?.());
</script>

<template>
    <dialog ref="dialogo" class="mp-panel" :aria-label="titulo" @close="abierto = false" @click.self="abierto = false">
        <div class="flex min-h-full flex-col">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-border bg-white px-4 py-3">
                <h2 class="font-display text-xl font-semibold">{{ titulo }}</h2>
                <CloseButton @click="abierto = false" />
            </div>
            <div class="flex-1 p-4"><slot /></div>
            <div v-if="$slots.pie" class="sticky bottom-0 border-t border-border bg-white p-4"><slot name="pie" /></div>
        </div>
    </dialog>
</template>
