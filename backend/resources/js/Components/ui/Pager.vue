<script setup>
import { Link } from '@inertiajs/vue3';

// A Laravel paginator, as sent to the page.
defineProps({ list: Object });
</script>

<template>
    <nav v-if="list.last_page > 1" class="wt-pager" aria-label="Pages">
        <Link v-if="list.prev_page_url" class="btn co-small ghost" :href="list.prev_page_url">Previous</Link>
        <span>Page {{ list.current_page }} of {{ list.last_page }}</span>
        <Link v-if="list.next_page_url" class="btn co-small ghost" :href="list.next_page_url">Next</Link>
    </nav>
</template>
