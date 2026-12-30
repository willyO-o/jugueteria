<script setup>
import { ref } from 'vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/**
 * Acordeón simple para la ficha de producto (información, cuidados, envíos…).
 */
const props = defineProps({
    title: { type: String, required: true },
    open: { type: Boolean, default: false },
});

const isOpen = ref(props.open);
</script>

<template>
    <div>
        <button
            type="button"
            class="mp-accordion-trigger"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            {{ title }}
            <StorefrontIcon
                name="chevron-down"
                class="h-4 w-4 transition-transform"
                :class="{ 'rotate-180': isOpen }"
            />
        </button>
        <div v-show="isOpen" class="mp-accordion-panel">
            <slot />
        </div>
    </div>
</template>
