<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineProps({ category: Object });
</script>

<template>
    <PublicLayout :title="category.title" back="/partners">
        <div class="title-row"><h1>{{ category.title }}</h1><p class="subtle">{{ category.text }}</p></div>
        <div class="grid cols-2">
            <div class="card panel">
                <h2>{{ category.title }}</h2>
                <p class="notice">Online registration for this category is not open yet. Call our partner team to get started.</p>
                <a class="btn full" href="tel:+18005550199">Call Partner Team</a>
                <Link class="btn ghost full" href="/join">Return to Registration</Link>
            </div>
            <img class="card" :src="`/images/${category.image}`" alt="">
        </div>
    </PublicLayout>
</template>
