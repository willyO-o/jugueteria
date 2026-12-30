<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

/**
 * Inyecta datos estructurados schema.org como <script type="application/ld+json">.
 * `data` puede ser un objeto o un array de objetos (varios bloques).
 */
const props = defineProps({
    data: { type: [Object, Array], required: true },
    headKey: { type: String, default: 'ld-json' },
});

const json = computed(() => JSON.stringify(props.data));
</script>

<template>
    <Head>
        <component
            :is="'script'"
            :key="headKey"
            :head-key="headKey"
            type="application/ld+json"
            v-html="json"
        />
    </Head>
</template>
