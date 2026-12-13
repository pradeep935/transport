<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({ label: String, value: [String, Number], icon: String, href: String, tone: String });
</script>

<template>
    <component :is="href ? Link : 'div'" class="db-kpi op-kpi" :href="href">
        <span class="db-kpi-icon" :class="tone"><Icon :name="icon" /></span>
        <span><small>{{ label }}</small><strong>{{ value }}</strong></span>
    </component>
</template>
