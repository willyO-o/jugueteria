<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useMarca } from '@/Composables/useMarca.js';

/** Logo de la plataforma (`empresa.logo`); sin logo cargado, el nombre comercial en texto. */
const page = usePage();
const { nombre } = useMarca();
const logoUrl = computed(() => page.props.marca?.logoUrl ?? null);
</script>

<template>
    <Link :href="route('storefront.home')" :aria-label="`${nombre} — inicio`" class="inline-flex items-center">
        <img v-if="logoUrl" :src="logoUrl" :alt="nombre" class="h-10 w-auto max-w-[180px] object-contain" />
        <span v-else class="text-2xl font-semibold font-display text-primary">{{ nombre }}</span>
    </Link>
</template>
