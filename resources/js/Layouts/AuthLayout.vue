<script setup>
import LangSwitch from '../Components/LangSwitch.vue';
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Logo from '../Components/Logo.vue';

defineProps({
    back: { type: String, default: '/' },
    headline: { type: Array, default: () => ['Every truck. Every trip.', 'One place.'] },
    text: { type: String, default: 'Manage your vehicles, documents and trips from one place.' },
});
const status = computed(() => usePage().props.flash.status);
</script>

<template>
    <main class="login-screen">
        <aside class="login-visual">
            <img src="/images/login.png" alt="">
            <Link class="login-back" :href="back">← <span>Back</span></Link>
            <div class="login-visual-copy">
                <p class="login-kicker">Wheeltrack</p>
                <h2>{{ headline[0] }}<br>{{ headline[1] }}</h2>
                <p>{{ text }}</p>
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
