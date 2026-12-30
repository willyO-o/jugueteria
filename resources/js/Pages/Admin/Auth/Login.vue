<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminGuestLayout from '@/Layouts/AdminGuestLayout.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminMarcaInicial from '@/Components/Admin/common/AdminMarcaInicial.vue';
import { useMarca } from '@/Composables/useMarca.js';

/**
 * Acceso al panel. Pantalla aparte de la de la tienda (`/login`): otra tabla de cuentas y otro
 * guard, así que una cuenta de cliente no entra por aquí.
 */
defineOptions({ layout: AdminGuestLayout });

const { nombre: nombreMarca } = useMarca();

const form = useForm({ email: '', password: '', remember: false });

function enviar() {
    form.post(route('admin.login.store'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Acceso al panel" />

    <main class="mp-admin-login">
        <div class="mp-admin-login-card">
            <div class="mb-6 flex items-center gap-2.5">
                <AdminMarcaInicial tamano="md" />
                <div class="min-w-0 leading-tight">
                    <h1 class="truncate text-base font-semibold text-admin-text">{{ nombreMarca }} · Admin</h1>
                    <p class="text-[13px] text-admin-text-secondary">Ingresa con tu cuenta del panel</p>
                </div>
            </div>

            <form class="space-y-4" novalidate @submit.prevent="enviar">
                <AdminField label="Correo" for="admin-email" :error="form.errors.email">
                    <input
                        id="admin-email"
                        v-model="form.email"
                        type="email"
                        class="input-admin"
                        autocomplete="username"
                        required
                        autofocus
                    />
                </AdminField>

                <AdminField label="Contraseña" for="admin-password" :error="form.errors.password">
                    <input
                        id="admin-password"
                        v-model="form.password"
                        type="password"
                        class="input-admin"
                        autocomplete="current-password"
                        required
                    />
                </AdminField>

                <label class="flex items-center gap-2 text-[13px] text-admin-text-secondary">
                    <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-admin-border" />
                    Mantener la sesión iniciada
                </label>

                <button type="submit" class="btn-admin btn-admin-primary w-full justify-center" :disabled="form.processing">
                    {{ form.processing ? 'Entrando…' : 'Entrar' }}
                </button>
            </form>
        </div>
    </main>
</template>
