<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';

// tabs: [value, label, count?]. The chosen tab goes in the query as `param`.
const props = defineProps({ url: String, param: String, tabs: Array, active: [String, Number], search: String, placeholder: String });
const query = ref(props.search);
const href = (value) => (value ? `${props.url}?${props.param}=${value}` : props.url);
const find = () => router.get(props.url, { ...(props.param && props.active ? { [props.param]: props.active } : {}), ...(query.value ? { q: query.value } : {}) }, { preserveState: true });
</script>

<template>
    <div class="ad-filters">
        <nav v-if="tabs" class="co-filter op-tabs">
            <Link v-for="[value, label, count] in tabs" :key="value" :href="href(value)" :class="{ active: value === active }">{{ label }}<template v-if="count !== undefined"> ({{ count }})</template></Link>
        </nav>
        <form class="op-search" role="search" @submit.prevent="find"><input v-model="query" :placeholder="placeholder" :aria-label="placeholder"></form>
    </div>
</template>
