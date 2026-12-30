<script setup>
import { ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import ListaCategorias from '@/Components/Storefront/Catalogo/ListaCategorias.vue';

/** Filtros del catálogo. No guarda estado: emite el cambio y la página lo lleva a la URL. */
const props = defineProps({
    filtros: { type: Object, required: true },
    marcas: { type: Array, required: true },
    camino: { type: Array, required: true },
    /** Distingue los `id` cuando se muestra a la vez en el lateral y en el panel de móvil. */
    prefijo: { type: String, required: true },
});
const emit = defineEmits(['cambiar']);

const EDADES = [0, 1, 3, 5, 8, 12];
const minimo = ref('');
const maximo = ref('');
watch(() => props.filtros, (f) => {
    minimo.value = f.precio_min ?? '';
    maximo.value = f.precio_max ?? '';
}, { immediate: true });
</script>

<template>
    <div class="space-y-7">
        <nav aria-label="Categorías">
            <p class="mp-filtro-titulo">Categorías</p>
            <Link :href="route('storefront.catalogo')" class="mp-categoria" :class="{ 'mp-categoria-activa': !camino.length }">Todos los juguetes</Link>
            <ListaCategorias :camino="camino.map((c) => c.slug)" />
        </nav>

        <fieldset>
            <legend class="mp-filtro-titulo">¿Para qué edad?</legend>
            <div class="flex flex-wrap gap-2">
                <button v-for="edad in EDADES" :key="edad" type="button" class="mp-chip" :class="{ 'mp-chip-activo': filtros.edad === edad }" :aria-pressed="filtros.edad === edad" @click="emit('cambiar', { edad: filtros.edad === edad ? null : edad })">
                    {{ edad === 0 ? 'Bebés' : edad === 1 ? '1 año' : `${edad} años` }}
                </button>
            </div>
        </fieldset>

        <form @submit.prevent="emit('cambiar', { precio_min: minimo, precio_max: maximo })">
            <p class="mp-filtro-titulo">Precio (Bs)</p>
            <div class="flex items-center gap-2">
                <input v-model="minimo" type="number" min="0" inputmode="numeric" placeholder="Mín." aria-label="Precio mínimo" class="mp-field min-w-0" />
                <input v-model="maximo" type="number" min="0" inputmode="numeric" placeholder="Máx." aria-label="Precio máximo" class="mp-field min-w-0" />
                <button type="submit" class="btn btn-outline-primary shrink-0 px-3 py-2.5">Aplicar</button>
            </div>
        </form>

        <div v-if="marcas.length">
            <label :for="`${prefijo}-marca`" class="mp-filtro-titulo block">Marca</label>
            <select :id="`${prefijo}-marca`" class="mp-field" :value="filtros.marca ?? ''" @change="emit('cambiar', { marca: $event.target.value })">
                <option value="">Todas</option>
                <option v-for="marca in marcas" :key="marca.slug" :value="marca.slug">{{ marca.nombre }}</option>
            </select>
        </div>

        <label class="flex cursor-pointer items-center gap-3 text-[15px] font-bold">
            <input type="checkbox" class="h-5 w-5 rounded-sm border-border text-primary focus:ring-primary" :checked="filtros.oferta" @change="emit('cambiar', { oferta: $event.target.checked })" />
            Sólo ofertas
        </label>
    </div>
</template>
