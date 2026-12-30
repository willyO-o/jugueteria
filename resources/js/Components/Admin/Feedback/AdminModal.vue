<script setup>
import { nextTick, ref, watch } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import { useScrollLock } from '@/Composables/useScrollLock.js';

/**
 * Modal accesible del admin — para confirmaciones, formularios pequeños y
 * ediciones rápidas (no flujos de varios pasos, eso va en página completa).
 * Cierra con Esc y con clic en el backdrop; atrapa el foco de forma básica.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: null },
    // `lg` para formularios con varias columnas (ej. sucursales); el resto usa el ancho de siempre.
    size: { type: String, default: 'md', validator: (valor) => ['md', 'lg'].includes(valor) },
});

const emit = defineEmits(['close']);

const panel = ref(null);

function onKeydown(e) {
    if (e.key === 'Escape') {
        emit('close');
        return;
    }
    if (e.key !== 'Tab' || !panel.value) return;
    const focusables = panel.value.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
    );
    if (!focusables.length) return;
    const first = focusables[0];
    const lastEl = focusables[focusables.length - 1];
    if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        lastEl.focus();
    } else if (!e.shiftKey && document.activeElement === lastEl) {
        e.preventDefault();
        first.focus();
    }
}

useScrollLock(() => props.open);

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        nextTick(() => {
            panel.value?.querySelector('input, button, textarea, select, a[href]')?.focus();
        });
    },
);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-150 motion-reduce:transition-none"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150 motion-reduce:transition-none"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-50 font-admin" @keydown="onKeydown">
                <div class="mp-admin-overlay">
                    <div class="mp-admin-modal-wrapper" @click.self="emit('close')">
                        <div
                            ref="panel"
                            class="mp-admin-modal"
                            :class="{ 'mp-admin-modal-lg': size === 'lg' }"
                            role="dialog"
                            aria-modal="true"
                            :aria-label="title ?? undefined"
                        >
                            <div v-if="title || $slots.header" class="mp-admin-modal-header">
                                <slot name="header">
                                    <h2 class="text-sm font-semibold text-admin-text">{{ title }}</h2>
                                </slot>
                                <button type="button" class="mp-admin-icon-btn h-8 w-8" aria-label="Cerrar" @click="emit('close')">
                                    <AdminFontIcon name="x" :size="16" />
                                </button>
                            </div>

                            <div class="mp-admin-modal-body">
                                <slot />
                            </div>

                            <div v-if="$slots.footer" class="mp-admin-modal-footer">
                                <slot name="footer" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
