<script setup>
import { ref, watch } from 'vue';
import { useMarca } from '@/Composables/useMarca.js';

/**
 * Miniatura de la tienda (sidebar, menú móvil, POS, login, factura): el favicon de la base de datos
 * si existe; si no hay favicon, o la imagen no carga (archivo borrado del disco), la inicial del
 * nombre sobre el color primario. Nombre y favicon salen de {@see useMarca}; aquí sólo se pinta.
 */
defineProps({
    // `md` para cabeceras un poco más grandes (login, documento de factura).
    tamano: { type: String, default: 'sm' },
});

const { inicial, faviconUrl } = useMarca();

const faviconRoto = ref(false);

// Un favicon nuevo (cambiado en Configuración) merece otro intento aunque el anterior fallara.
watch(faviconUrl, () => { faviconRoto.value = false; });
</script>

<template>
    <span
        class="mp-admin-marca-inicial"
        :class="{
            'mp-admin-marca-inicial-md': tamano === 'md',
            'mp-admin-marca-inicial-imagen': faviconUrl && !faviconRoto,
        }"
        aria-hidden="true"
    >
        <img
            v-if="faviconUrl && !faviconRoto"
            :src="faviconUrl"
            alt=""
            class="h-full w-full object-contain"
            @error="faviconRoto = true"
        />
        <template v-else>{{ inicial }}</template>
    </span>
</template>
