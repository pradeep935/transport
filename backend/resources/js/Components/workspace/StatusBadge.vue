<script setup>
import { computed } from 'vue';
import Badge from '../ui/Badge.vue';

const props = defineProps({ load: Object });
const state = computed(() => {
    const l = props.load;
    return {
        open: ['Open for bids', 'yellow'],
        awarded: ['Bid accepted', 'green'],
        ontrip: l.trip?.delayed ? ['Delayed', 'red'] : ['In transit', 'green'],
        delivered: ['Delivered', 'green'],
        cancelled: ['Cancelled', 'red'],
        lost: ['Given to another', 'red'],
    }[l.status];
});
</script>

<template><Badge v-if="state" :tone="state[1]">{{ state[0] }}</Badge></template>
