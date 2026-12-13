<script setup>
import { Head, router } from '@inertiajs/vue3';
import Logo from '../Components/Logo.vue';
</script>

<template>
    <Head title="Dashboard" />
    <main class="wt-simple">
        <Logo />
        <h1>Welcome</h1>
        <p class="subtle">This account has no company or driver profile.</p>
        <button class="btn dark" @click="router.post('/logout')">Logout</button>
    </main>
</template>
