<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import StoreLogo from '@/Components/Storefront/Layout/StoreLogo.vue';

const page = usePage();
const usuario = computed(() => page.props.auth?.user ?? null);
</script>

<template>
    <header class="mp-header">
        <div class="mp-container flex items-center justify-between py-3">
            <StoreLogo />
            <nav aria-label="Cuenta" class="flex items-center gap-1">
                <Link v-if="usuario" :href="route('dashboard')" class="mp-navlink">Mi cuenta</Link>
                <template v-else>
                    <Link :href="route('login')" class="mp-navlink">Iniciar sesión</Link>
                    <Link :href="route('register')" class="mp-navlink">Crear cuenta</Link>
                </template>
            </nav>
        </div>
    </header>
</template>
