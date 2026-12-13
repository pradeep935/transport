<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ items: Array, base: String });
const active = defineModel({ type: String });
</script>

<template>
    <nav class="co-filter op-tabs">
        <Link v-for="[key, label, count] in items" :key="key" :href="`${base}?tab=${encodeURIComponent(key)}`" :class="{ active: key === active }" preserve-scroll @click="active = key">{{ label }}<template v-if="count !== undefined"> ({{ count }})</template></Link>
    </nav>
</template>
