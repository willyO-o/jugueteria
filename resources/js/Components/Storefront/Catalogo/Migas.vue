<script setup>
import { Link } from '@inertiajs/vue3';

/** Ruta de navegación. `camino` = [{ nombre, slug }]; con `actual`, todas las categorías son enlaces. */
defineProps({
    camino: { type: Array, required: true },
    actual: { type: String, default: null },
});
</script>

<template>
    <nav aria-label="Ruta de navegación" class="text-sm text-muted">
        <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <li><Link :href="route('storefront.catalogo')" class="hover:text-primary hover:underline">Catálogo</Link></li>
            <li v-for="(categoria, i) in camino" :key="categoria.slug" class="flex items-center gap-2">
                <span aria-hidden="true">/</span>
                <Link v-if="actual || i < camino.length - 1" :href="route('storefront.categoria', categoria.slug)" class="hover:text-primary hover:underline">{{ categoria.nombre }}</Link>
                <span v-else aria-current="page">{{ categoria.nombre }}</span>
            </li>
        </ol>
    </nav>
</template>
