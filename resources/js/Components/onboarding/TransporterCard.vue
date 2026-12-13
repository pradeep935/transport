<script setup>
import { computed } from 'vue';
import Badge from '../ui/Badge.vue';

const props = defineProps({ transporter: Object });
const initials = computed(() => props.transporter.name.split(' ').map((w) => w[0]).join('').slice(0, 2));
</script>

<template>
    <div class="tr-card">
        <div class="tr-card-head">
            <span class="tr-logo">{{ initials }}</span>
            <div><strong>{{ transporter.name }}</strong><small>Transporter ID {{ transporter.code }}</small></div>
            <Badge tone="green">Verified Transporter</Badge>
        </div>
        <dl class="api-grid">
            <div><dt>Contact Number</dt><dd>{{ transporter.contact }}</dd></div>
            <div><dt>Email Address</dt><dd>{{ transporter.email }}</dd></div>
            <div><dt>Operating Base</dt><dd>{{ transporter.base }}</dd></div>
            <div><dt>Fleet Size</dt><dd>{{ transporter.fleet ?? '—' }} vehicles</dd></div>
            <div class="wide"><dt>On Wheeltrack Since</dt><dd>{{ transporter.since }}</dd></div>
        </dl>
    </div>
</template>
