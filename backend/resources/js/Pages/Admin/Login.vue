<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Logo from '../../Components/Logo.vue';
import Field from '../../Components/Field.vue';

const form = useForm({ email: '', password: '', code: '' });
</script>

<template>
    <Head title="Admin Login" />
    <main class="wt-simple">
        <Logo />
        <div class="auth-card wt-admin-login">
            <h1>Admin Login</h1>
            <form @submit.prevent="form.post('/admin/login', { onError: (errors) => errors.email && form.reset('password', 'code') })">
                <Field v-model="form.email" label="Email" type="email" autocomplete="username" :error="form.errors.email" required />
                <Field v-model="form.password" label="Password" type="password" autocomplete="current-password" :error="form.errors.password" required />
                <Field v-if="form.errors.code || form.code" v-model="form.code" label="Authenticator code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" :error="form.errors.code" />
                <button class="btn full auth-submit" :disabled="form.processing">Login</button>
            </form>
        </div>
    </main>
</template>
