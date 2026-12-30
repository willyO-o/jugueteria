<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/** Campo «Buscar» de los listados. */
const modelo = defineModel({ type: String, default: '' });

defineProps({
    id: { type: String, required: true },
    placeholder: { type: String, default: 'Buscar…' },
});
</script>

<template>
    <div>
        <label :for="id" class="label-admin">Buscar</label>
        <div class="relative">
            <AdminFontIcon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-admin-text-muted" />
            <input :id="id" v-model="modelo" type="search" class="input-admin w-full pl-8 sm:w-64" :placeholder="placeholder" />
        </div>
    </div>
</template>
