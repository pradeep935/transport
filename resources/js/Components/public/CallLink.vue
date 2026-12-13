<script setup>
import { usePage } from '@inertiajs/vue3';
import Icon from '../ui/Icon.vue';
</script>

<template>
    <a v-if="usePage().props.contact.phone" class="call-link" :href="`tel:${usePage().props.contact.phone.replace(/[^+0-9]/g, '')}`" aria-label="Call Us"><span class="call-icon"><Icon name="phone" /></span><span>Call Us</span></a>
    <span v-else />
</template>
