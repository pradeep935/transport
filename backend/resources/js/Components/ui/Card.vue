<script setup>
defineProps({ title: String });
</script>

<template>
    <section class="db-card co-card">
        <header class="db-card-head"><h2><slot name="title">{{ title }}</slot></h2><slot name="head" /></header>
        <slot />
    </section>
</template>
