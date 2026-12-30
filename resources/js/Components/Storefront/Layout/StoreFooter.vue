<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useMarca } from '@/Composables/useMarca.js';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/** Pie: sólo muestra los datos de contacto que estén cargados en Configuración. */
const { nombre } = useMarca();
const page = usePage();
const tienda = computed(() => page.props.tienda ?? {});
const redes = computed(() => [['facebook', 'Facebook'], ['instagram', 'Instagram'], ['tiktok', 'TikTok']].filter(([red]) => tienda.value.redes?.[red]));
const anio = new Date().getFullYear();
</script>

<template>
    <footer class="mp-footer">
        <div class="mp-container">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="font-display text-2xl font-semibold text-white">{{ nombre }}</p>
                    <p class="mt-3 max-w-xs leading-relaxed">Coordinamos la entrega en La Paz y El Alto. Al resto del país enviamos por pagar.</p>
                    <ul v-if="redes.length" class="mt-4 flex gap-2">
                        <li v-for="[red, label] in redes" :key="red"><a :href="tienda.redes[red]" target="_blank" rel="noopener" class="inline-flex h-11 w-11 items-center justify-center rounded-control bg-white/10 hover:bg-white/20" :aria-label="label"><StorefrontIcon :name="red" class="h-5 w-5" /></a></li>
                    </ul>
                </div>
                <nav v-if="tienda.categorias?.length" aria-label="Categorías del pie">
                    <p class="font-bold text-white">Juguetes</p>
                    <ul class="mt-3 space-y-2">
                        <li v-for="categoria in tienda.categorias.slice(0, 6)" :key="categoria.id"><Link :href="route('storefront.categoria', categoria.slug)">{{ categoria.nombre }}</Link></li>
                        <li><Link :href="route('storefront.catalogo')">Todo el catálogo</Link></li>
                    </ul>
                </nav>
                <address v-if="tienda.whatsappUrl || tienda.telefono || tienda.correo || tienda.direccion || tienda.horario" class="not-italic">
                    <p class="font-bold text-white">Contacto</p>
                    <ul class="mt-3 space-y-2">
                        <li v-if="tienda.whatsappUrl"><a :href="tienda.whatsappUrl" target="_blank" rel="noopener">Escríbenos por WhatsApp</a></li>
                        <li v-if="tienda.telefono"><a :href="`tel:${tienda.telefono}`">{{ tienda.telefono }}</a></li>
                        <li v-if="tienda.correo"><a :href="`mailto:${tienda.correo}`">{{ tienda.correo }}</a></li>
                        <li v-if="tienda.direccion">{{ tienda.direccion }}</li>
                        <li v-if="tienda.horario">{{ tienda.horario }}</li>
                    </ul>
                </address>
            </div>
            <p class="mt-10 border-t border-white/15 pt-6 text-sm">© {{ anio }} {{ nombre }}</p>
        </div>
    </footer>
</template>
