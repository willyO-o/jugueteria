<script setup>
/** Jirafa armada con bloques: la ilustración de la portada. Una pieza = [columna, fila, ancho, color]. */
const U = 24;
const COLOR = { a: 'fill-accent', r: 'fill-secondary', b: 'fill-white' };
const PIEZAS = [
    [0, 12, 6, 'b'], [6, 12, 7, 'b'],
    [4, 11, 2, 'r'], [9, 11, 2, 'r'], [4, 10, 2, 'a'], [9, 10, 2, 'a'], [4, 9, 2, 'a'], [9, 9, 2, 'a'],
    [4, 8, 2, 'a'], [6, 8, 2, 'r'], [8, 8, 3, 'a'], [4, 7, 4, 'a'], [8, 7, 2, 'r'], [10, 7, 1, 'a'],
    [4, 6, 2, 'r'], [4, 5, 2, 'a'], [4, 4, 2, 'r'], [4, 3, 2, 'a'],
    [1, 2, 2, 'r'], [3, 2, 3, 'a'], [2, 1, 4, 'a'], [3, 0, 1, 'r'], [5, 0, 1, 'r'],
];
</script>

<template>
    <svg :viewBox="`-4 -10 ${13 * U + 8} ${13 * U + 14}`" aria-hidden="true">
        <g v-for="([x, y, ancho, color], i) in PIEZAS" :key="i" class="mp-pieza" :class="COLOR[color]" :style="{ animationDelay: `${i * 35}ms` }">
            <rect v-for="n in ancho" :key="n" :x="(x + n - 1) * U + 5" :y="y * U - 5" :width="U - 10" height="8" rx="2" />
            <rect :x="x * U + 1" :y="y * U + 1" :width="ancho * U - 2" :height="U - 2" rx="3" />
        </g>
        <circle class="mp-pieza fill-dark" :style="{ animationDelay: '900ms' }" :cx="3.4 * U" :cy="1.55 * U" r="4" />
    </svg>
</template>
