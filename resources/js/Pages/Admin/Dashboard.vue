<script setup>
import { Head } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminStatCard from '@/Components/Admin/common/AdminStatCard.vue';

/** Inicio del panel. Los indicadores del negocio se suman con cada módulo. */
defineProps({
    resumen: { type: Object, required: true },
});
</script>

<template>
    <Head title="Dashboard" />

    <AdminPageHeader title="Dashboard" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <AdminStatCard label="Cuentas activas" :value="resumen.usuarios" icon="users" />
        <AdminStatCard label="Usuarios del panel activos" :value="resumen.administradores" icon="shield" />
    </div>
</template>
