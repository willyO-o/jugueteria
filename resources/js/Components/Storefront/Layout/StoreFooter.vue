<script setup>
import { useMarca } from '@/Composables/useMarca.js';

const { nombre } = useMarca();
const anio = new Date().getFullYear();
</script>

<template>
    <footer class="mp-footer">
        <div class="mp-container">© {{ anio }} {{ nombre }}</div>
    </footer>
</template>
