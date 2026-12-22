<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';

// A Laravel paginator, as sent to the page. With very long lists the admin can jump straight to a page.
const props = defineProps({ list: Object });
const target = ref(props.list.current_page);
const jump = () => {
    const page = Math.min(Math.max(Number(target.value) || 1, 1), props.list.last_page);
    router.get(props.list.first_page_url.replace(/([?&])page=\d+&?/, '$1'), { page }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <nav v-if="list.last_page > 1" class="wt-pager" aria-label="Pages">
        <Link v-if="list.prev_page_url" class="btn co-small ghost" :href="list.first_page_url">First</Link>
        <Link v-if="list.prev_page_url" class="btn co-small ghost" :href="list.prev_page_url">Previous</Link>
        <span>Page {{ list.current_page }} of {{ list.last_page.toLocaleString() }} · {{ list.total.toLocaleString() }} records</span>
        <Link v-if="list.next_page_url" class="btn co-small ghost" :href="list.next_page_url">Next</Link>
        <Link v-if="list.next_page_url" class="btn co-small ghost" :href="list.last_page_url">Last</Link>
        <form class="wt-pager-jump" @submit.prevent="jump">
            <input v-model.number="target" type="number" min="1" :max="list.last_page" aria-label="Go to page">
            <button class="btn co-small ghost" type="submit">Go</button>
        </form>
    </nav>
</template>

<style scoped>
.wt-pager-jump { display: inline-flex; gap: 6px; }
.wt-pager-jump input { width: 80px; min-height: 32px; padding: 4px 8px; border: 1px solid #d8dee8; border-radius: 8px; }
</style>
