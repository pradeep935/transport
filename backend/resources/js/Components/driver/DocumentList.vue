<script setup>
import Badge from '../ui/Badge.vue';
import Icon from '../ui/Icon.vue';

defineProps({ documents: Array });
</script>

<template>
    <ul class="db-docs">
        <li v-for="doc in documents" :key="doc.name">
            <span class="db-doc-icon"><Icon name="idCard" /></span>
            <span class="db-doc-name"><strong>{{ doc.name }}</strong><small v-if="doc.validUpto">Valid Upto {{ doc.validUpto }}</small></span>
            <Badge :tone="doc.ok ? 'green' : doc.status === 'Expired' ? 'red' : 'yellow'">{{ doc.status }}</Badge>
        </li>
    </ul>
</template>
