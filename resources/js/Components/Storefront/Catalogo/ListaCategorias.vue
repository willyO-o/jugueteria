<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

/** Árbol de categorías a cualquier profundidad. Sólo se despliega la rama en la que está el cliente. */
const props = defineProps({
    /** Slugs desde la raíz hasta la categoría actual. */
    camino: { type: Array, default: () => [] },
    /** Rama a mostrar; por defecto, las raíces. */
    categorias: { type: Array, default: null },
});

const page = usePage();
const lista = computed(() => props.categorias ?? page.props.tienda?.categorias ?? []);
const actual = computed(() => props.camino.at(-1));
</script>

<template>
    <ul>
        <li v-for="categoria in lista" :key="categoria.id">
            <Link
                :href="route('storefront.categoria', categoria.slug)"
                class="mp-categoria"
                :class="{ 'mp-categoria-activa': actual === categoria.slug }"
                :aria-current="actual === categoria.slug ? 'page' : undefined"
            >
                {{ categoria.nombre }}
            </Link>
            <ListaCategorias v-if="categoria.hijas.length && camino.includes(categoria.slug)" :categorias="categoria.hijas" :camino="camino" class="ml-3 border-l border-border pl-1" />
        </li>
    </ul>
</template>
