<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Tabla de datos del admin. Config por `columns`, celdas vía slot `cell-<key>`.
 * Alto de fila consistente, bordes horizontales sutiles, header ordenable.
 * No pagina ni filtra — eso es responsabilidad del servidor + la página.
 *
 * columns: [{ key, label, align?: 'left'|'right'|'center', sortable?: bool }]
 */
defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
    rowKey: { type: String, default: 'id' },
    sort: { type: String, default: null },
    direction: { type: String, default: 'asc' },
    selectable: { type: Boolean, default: false },
});

const emit = defineEmits(['sort']);

const alignClass = {
    left: 'text-left',
    right: 'text-right',
    center: 'text-center',
};
</script>

<template>
    <div class="mp-admin-table-wrap">
        <table class="mp-admin-table">
            <thead>
                <tr>
                    <th v-if="selectable" class="w-10">
                        <input type="checkbox" class="rounded border-admin-border text-admin-primary focus:ring-admin-primary" aria-label="Seleccionar todo" />
                    </th>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        :class="alignClass[col.align] || 'text-left'"
                    >
                        <button
                            v-if="col.sortable"
                            type="button"
                            class="mp-admin-table-sort"
                            @click="emit('sort', col.key)"
                        >
                            {{ col.label }}
                            <AdminFontIcon
                                :name="sort === col.key && direction === 'desc' ? 'arrowDown' : 'arrowUp'"
                                :size="12"
                                :class="sort === col.key ? 'text-admin-primary' : 'text-admin-text-muted'"
                            />
                        </button>
                        <span v-else>{{ col.label }}</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row[rowKey]">
                    <td v-if="selectable" class="w-10">
                        <input type="checkbox" class="rounded border-admin-border text-admin-primary focus:ring-admin-primary" :aria-label="`Seleccionar fila ${row[rowKey]}`" />
                    </td>
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        :class="alignClass[col.align] || 'text-left'"
                    >
                        <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                            {{ row[col.key] }}
                        </slot>
                    </td>
                </tr>
            </tbody>
        </table>

        <slot v-if="!rows.length" name="empty" />
    </div>
</template>
