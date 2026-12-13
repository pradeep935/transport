<script setup>
import LangSwitch from '../Components/LangSwitch.vue';
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import CallLink from '../Components/public/CallLink.vue';
import Logo from '../Components/Logo.vue';
import Icon from '../Components/ui/Icon.vue';

defineProps({
    title: String,
    back: String,
    help: { type: Object, default: () => ({ title: 'Need help with Wheeltrack?', text: "Talk to our team and we'll guide you through it.", cta: 'Call Us' }) },
});
const phone = computed(() => usePage().props.contact.phone?.replace(/[^+0-9]/g, ''));
</script>

<template>
    <Head :title="title" />
    <main class="shell">
        <header class="topbar">
            <Link v-if="back" class="back-link" :href="back" aria-label="Back"><Icon name="back" /><span>Back</span></Link><span v-else />
            <Link href="/" aria-label="Wheeltrack home"><Logo size="md" /></Link>
            <span class="db-actions"><LangSwitch /><CallLink /></span>
        </header>
        <section class="page wide"><slot /></section>
        <footer class="site-footer"><div class="help-band"><div><strong>{{ help.title }}</strong><span>{{ help.text }}</span></div><a v-if="phone" class="btn" :href="`tel:${phone}`"><Icon name="phone" /><span>{{ help.cta }}</span></a></div></footer>
    </main>
</template>
