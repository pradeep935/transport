<script setup>
import LangSwitch from '../Components/LangSwitch.vue';
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Logo from '../Components/Logo.vue';

const status = computed(() => usePage().props.flash.status);
</script>

<template>
    <main class="login-screen">
        <aside class="login-visual">
            <img src="/images/login.png" alt="">
            <Link class="login-back" href="/">← <span>Back</span></Link>
            <div class="login-visual-copy">
                <p class="login-kicker">Wheeltrack</p>
                <h2>Every truck. Every trip.<br>One place.</h2>
                <p>Manage your vehicles, documents and trips from one place.</p>
            </div>
        </aside>
        <section class="login-side">
            <header class="login-head"><LangSwitch /></header>
            <div class="login-body">
                <div class="login-hero"><Logo /></div>
                <div class="auth-card">
                    <p v-if="status" class="wt-status" role="status">{{ status }}</p>
                    <slot />
                </div>
            </div>
        </section>
    </main>
</template>
