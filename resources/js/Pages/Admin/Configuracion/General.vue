<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminFormSection from '@/Components/Admin/Forms/AdminFormSection.vue';
import AdminImageUploader from '@/Components/Admin/Forms/AdminImageUploader.vue';

/** Nombre, logo y contacto de la tienda: se ven en la parte pública y en el panel. */
const props = defineProps({ empresa: { type: Object, required: true } });

const { logoUrl, faviconUrl, ...campos } = props.empresa;
const form = useForm({
    ...Object.fromEntries(Object.entries(campos).map(([campo, valor]) => [campo, valor ?? ''])),
    logo: null,
    favicon: null,
    quitar_logo: false,
    quitar_favicon: false,
});
const logoActual = computed(() => (form.quitar_logo ? null : props.empresa.logoUrl));
const faviconActual = computed(() => (form.quitar_favicon ? null : props.empresa.faviconUrl));

function guardar() {
    form.transform((datos) => ({ ...datos, _method: 'put' })).post(route('admin.configuracion.update'), { forceFormData: true, preserveScroll: true, preserveState: 'errors' });
}
</script>

<template>
    <Head title="Configuración" />

    <AdminPageHeader title="Configuración de la tienda" :breadcrumbs="[{ label: 'Sistema' }, { label: 'Configuración' }]" />

    <AdminCard>
        <form class="divide-y divide-admin-border" @submit.prevent="guardar">
            <AdminFormSection title="Marca" description="Cuando tengas el nombre y el logo, cámbialos aquí: se actualizan en toda la tienda.">
                <AdminField label="Nombre de la tienda" for="empresa-nombre" :error="form.errors.nombre_comercial" required>
                    <input id="empresa-nombre" v-model="form.nombre_comercial" type="text" maxlength="80" class="input-admin" required />
                </AdminField>
                <AdminField label="Frase" for="empresa-eslogan" hint="Título grande de la portada." :error="form.errors.eslogan">
                    <input id="empresa-eslogan" v-model="form.eslogan" type="text" maxlength="140" class="input-admin" />
                </AdminField>
                <div class="form-grid-admin">
                    <AdminImageUploader v-model="form.logo" label="Logo" hint="Horizontal, con fondo transparente." :maximo-mb="2" :current-url="logoActual" :error="form.errors.logo" removable @remove="form.quitar_logo = true" />
                    <AdminImageUploader v-model="form.favicon" label="Icono del navegador" hint="Cuadrado." :maximo-mb="1" :current-url="faviconActual" :error="form.errors.favicon" removable @remove="form.quitar_favicon = true" />
                </div>
            </AdminFormSection>

            <AdminFormSection title="WhatsApp y contacto" description="Sin número de WhatsApp los clientes no pueden enviarte sus pedidos.">
                <div class="form-grid-admin">
                    <AdminField label="WhatsApp de ventas" for="empresa-whatsapp" hint="8 dígitos, sin el 591." :error="form.errors.whatsapp">
                        <input id="empresa-whatsapp" v-model="form.whatsapp" type="tel" class="input-admin" placeholder="7XXXXXXX" />
                    </AdminField>
                    <AdminField label="Otro teléfono" for="empresa-telefono" :error="form.errors.telefono">
                        <input id="empresa-telefono" v-model="form.telefono" type="tel" maxlength="30" class="input-admin" />
                    </AdminField>
                    <AdminField label="Correo" for="empresa-correo" :error="form.errors.correo_contacto">
                        <input id="empresa-correo" v-model="form.correo_contacto" type="email" class="input-admin" />
                    </AdminField>
                    <AdminField label="Horario" for="empresa-horario" :error="form.errors.horario_atencion">
                        <input id="empresa-horario" v-model="form.horario_atencion" type="text" maxlength="150" class="input-admin" placeholder="Lunes a sábado, 9:00 a 19:00" />
                    </AdminField>
                </div>
                <AdminField label="Dirección" for="empresa-direccion" :error="form.errors.direccion">
                    <input id="empresa-direccion" v-model="form.direccion" type="text" maxlength="255" class="input-admin" />
                </AdminField>
                <AdminField label="Mensaje sobre entregas" for="empresa-entrega" hint="Se muestra al cerrar el pedido. Por ejemplo, puntos de encuentro." :error="form.errors.mensaje_entrega">
                    <textarea id="empresa-entrega" v-model="form.mensaje_entrega" rows="2" maxlength="300" class="input-admin" />
                </AdminField>
            </AdminFormSection>

            <AdminFormSection title="Redes y buscadores">
                <div class="form-grid-admin">
                    <AdminField v-for="red in ['facebook', 'instagram', 'tiktok']" :key="red" :label="{ facebook: 'Facebook', instagram: 'Instagram', tiktok: 'TikTok' }[red]" :for="`empresa-${red}`" :error="form.errors[red]">
                        <input :id="`empresa-${red}`" v-model="form[red]" type="url" class="input-admin" placeholder="https://…" />
                    </AdminField>
                </div>
                <AdminField label="Descripción para Google" for="empresa-meta" :hint="`${form.meta_descripcion.length} de 160`" :error="form.errors.meta_descripcion">
                    <textarea id="empresa-meta" v-model="form.meta_descripcion" rows="2" maxlength="160" class="input-admin" />
                </AdminField>
            </AdminFormSection>

            <div class="flex justify-end pt-5">
                <button v-can="'configuracion.gestionar'" type="submit" class="btn-admin btn-admin-primary" :disabled="form.processing || !form.isDirty">{{ form.processing ? 'Guardando…' : 'Guardar cambios' }}</button>
            </div>
        </form>
    </AdminCard>
</template>
