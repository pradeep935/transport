<script setup>
// Label and value pairs of one record.
import Card from '../ui/Card.vue';

defineProps({ block: Object });
</script>

<template>
    <Card :title="block.title">
        <dl class="api-grid">
            <div v-for="([label, value], i) in block.rows" :key="i"><dt>{{ label }}</dt><dd>{{ value }}</dd></div>
        </dl>
    </Card>
</template>
