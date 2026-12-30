<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import StoreLogo from '@/Components/Storefront/Layout/StoreLogo.vue';
import ListaCategorias from '@/Components/Storefront/Catalogo/ListaCategorias.vue';
import PanelLateral from '@/Components/Storefront/common/PanelLateral.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/** Cabecera: logo, buscador, carrito y categorías. Sin enlaces de cuenta: para comprar no hace falta tener una. */
const page = usePage();
const tienda = computed(() => page.props.tienda ?? {});
const unidades = computed(() => page.props.carrito?.unidades ?? 0);
const camino = computed(() => (page.props.camino ?? []).map((c) => c.slug));

const menu = ref(false);
const buscar = ref('');
watch(() => page.props.filtros?.buscar, (texto) => (buscar.value = texto ?? ''), { immediate: true });

function enviar() {
    const texto = buscar.value.trim();
    router.get(route('storefront.catalogo'), texto ? { buscar: texto } : {});
}
</script>

<template>
    <header class="mp-header">
        <div class="mp-container flex flex-wrap items-center gap-x-3 gap-y-2 py-3 lg:gap-x-8">
            <button type="button" class="mp-boton-icono -ml-2 lg:hidden" aria-label="Abrir menú" :aria-expanded="menu" @click="menu = true"><StorefrontIcon name="menu" class="h-6 w-6" /></button>
            <StoreLogo />
            <form role="search" class="relative order-last w-full sm:order-none sm:w-auto sm:flex-1" @submit.prevent="enviar">
                <input v-model="buscar" type="search" enterkeyhint="search" maxlength="80" class="mp-field !bg-light pr-12" placeholder="Buscar juguetes o marcas" aria-label="Buscar juguetes" />
                <button type="submit" class="mp-boton-icono absolute right-0 top-1/2 -translate-y-1/2" aria-label="Buscar"><StorefrontIcon name="search" class="h-5 w-5" /></button>
            </form>
            <Link :href="route('storefront.carrito')" class="btn btn-accent ml-auto px-4 py-2.5 sm:ml-0" :aria-label="`Carrito, ${unidades} ${unidades === 1 ? 'juguete' : 'juguetes'}`">
                <StorefrontIcon name="cart" class="h-5 w-5" />
                <span class="hidden sm:inline">Carrito</span>
                <span v-if="unidades" class="tabular-nums">{{ unidades }}</span>
            </Link>
        </div>

        <nav v-if="tienda.categorias?.length" aria-label="Categorías" class="hidden border-t border-border lg:block">
            <ul class="mp-container flex gap-1 overflow-x-auto py-1.5">
                <li><Link :href="route('storefront.catalogo')" class="mp-navlink -ml-3" :class="{ 'mp-navlink-activo': page.component === 'Storefront/Catalogo' && !camino.length }">Todo el catálogo</Link></li>
                <li v-for="categoria in tienda.categorias" :key="categoria.id">
                    <Link :href="route('storefront.categoria', categoria.slug)" class="mp-navlink" :class="{ 'mp-navlink-activo': camino[0] === categoria.slug }">{{ categoria.nombre }}</Link>
                </li>
            </ul>
        </nav>

        <PanelLateral v-model="menu" titulo="Categorías">
            <Link :href="route('storefront.catalogo')" class="mp-categoria">Todo el catálogo</Link>
            <ListaCategorias :camino="camino" />
            <a v-if="tienda.whatsappUrl" :href="tienda.whatsappUrl" target="_blank" rel="noopener" class="btn btn-success mt-6 w-full"><StorefrontIcon name="whatsapp" class="h-5 w-5" /> Escríbenos</a>
        </PanelLateral>
    </header>
</template>
