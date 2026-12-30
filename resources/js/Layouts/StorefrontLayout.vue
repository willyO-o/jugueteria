<script setup>
import StoreHeader from '@/Components/Storefront/Layout/StoreHeader.vue';
import StoreFooter from '@/Components/Storefront/Layout/StoreFooter.vue';

/**
 * Layout público. PERSISTENTE (Inertia): no se re-monta entre visitas. Se declara como layout por defecto de
 * `Pages/Storefront/**` en `app.js`; las páginas no lo envuelven en su template.
 */
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-primary">
        <StoreHeader />
        <main class="flex-1">
            <slot />
        </main>
        <StoreFooter />
    </div>
</template>
