<script setup>
import Icon from '../ui/Icon.vue';

defineProps({ title: String, note: String, icon: { type: String, default: 'idCard' } });
</script>

<template>
    <section class="pd-section">
        <header v-if="title" class="pd-head">
            <span class="pd-head-icon"><Icon :name="icon" /></span>
            <div><h2>{{ title }}</h2><p>{{ note }}</p></div>
        </header>
        <slot />
    </section>
</template>
