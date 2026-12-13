<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ alerts: Array });
</script>

<template>
    <ul class="op-alerts">
        <li v-for="(a, i) in alerts" :key="i" class="op-alert" :class="a.tone">
            <i></i>
            <span><strong>{{ a.who }}</strong> <small v-if="a.route">{{ a.route }}</small><br>{{ a.text }}</span>
            <Link :href="a.url">View</Link>
        </li>
        <li v-if="!alerts.length">All clear.</li>
    </ul>
</template>
