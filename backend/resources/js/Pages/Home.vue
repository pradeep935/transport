<script setup>
import LangSwitch from '../Components/LangSwitch.vue';
import { Head, Link } from '@inertiajs/vue3';
import CallLink from '../Components/public/CallLink.vue';
import Logo from '../Components/Logo.vue';
import Icon from '../Components/ui/Icon.vue';
</script>

<template>
    <Head title="Home" />
    <main class="landing">
        <img class="landing-bg" src="/images/landing-truck.png" alt="Commercial truck on a highway in a logistics city environment">
        <div class="landing-top"><LangSwitch /><CallLink /></div>
        <section class="landing-content"><Logo size="xl" /></section>
        <div class="landing-actions">
            <Link v-if="$page.props.auth.user" class="btn landing-register" href="/dashboard"><Icon name="grid" /><span>Open Dashboard</span></Link>
            <template v-else>
                <Link class="btn landing-register" href="/join"><Icon name="driver" /><span>Register</span></Link>
                <Link class="btn landing-login" href="/login"><Icon name="login" /><span>Login</span></Link>
            </template>
        </div>
    </main>
</template>
