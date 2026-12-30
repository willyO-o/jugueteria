<script setup>
import StoreHeader from '@/Components/Storefront/Layout/StoreHeader.vue';
import StoreAviso from '@/Components/Storefront/Layout/StoreAviso.vue';
import StoreFooter from '@/Components/Storefront/Layout/StoreFooter.vue';

/**
 * Layout público. PERSISTENTE (Inertia): no se re-monta entre visitas. Se declara como layout por defecto de
 * `Pages/Storefront/**` en `app.js`; las páginas no lo envuelven en su template.
 */
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-dark">
        <a href="#contenido" class="mp-saltar">Ir al contenido</a>
        <StoreHeader />
        <main id="contenido" class="flex-1">
            <slot />
        </main>
        <StoreFooter />
        <StoreAviso />
    </div>
</template>
