<script setup>
import { Link } from '@inertiajs/vue3';
import art from './art';

defineProps({ title: String, text: String, icon: String, href: String });
</script>

<template>
    <Link class="card choice-card" :href="href">
        <span class="icon-circle" v-html="art[icon]" />
        <h3>{{ title }}</h3>
        <p>{{ text }}</p>
        <span class="arrow-action" aria-hidden="true">→</span>
    </Link>
</template>
