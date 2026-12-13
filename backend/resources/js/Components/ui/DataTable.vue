<script setup>
import { computed } from 'vue';

const props = defineProps({ headers: Array, rows: Array, empty: { type: String, default: 'Nothing here yet.' } });
const sticky = computed(() => /Action|Deliver|Reject|Invoice|Mark delivered|GPS/.test(props.headers.at(-1)));
</script>

<template>
    <div v-if="rows.length" class="co-table-wrap">
        <table class="co-table op-table" :class="{ 'op-sticky': sticky }">
            <thead><tr><th v-for="header in headers" :key="header">{{ header }}</th></tr></thead>
            <tbody><tr v-for="(row, index) in rows" :key="row.id ?? index"><slot :row="row" :index="index" /></tr></tbody>
        </table>
    </div>
    <p v-else class="co-empty">{{ empty }}</p>
</template>
