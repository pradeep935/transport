<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Field from '../../Components/Field.vue';

const form = useForm({ email: '', password: '' });
</script>

<template>
    <AuthLayout :headline="['Every transporter. Every truck.', 'Under control.']" text="Review registrations, approve trucks and keep an eye on loads and bids.">
        <Head title="Admin Login" />
        <h1>Admin Login</h1>
        <p class="subtle">Sign in to the Wheeltrack control panel.</p>
        <form @submit.prevent="form.post('/admin/login', { onError: (errors) => errors.email && form.reset('password') })">
            <Field v-model="form.email" label="Email" type="email" autocomplete="username" :error="form.errors.email" required />
            <Field v-model="form.password" label="Password" type="password" autocomplete="current-password" :error="form.errors.password" required />
            <button class="btn full auth-submit" :disabled="form.processing">Login</button>
        </form>
    </AuthLayout>
</template>
