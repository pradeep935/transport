<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';

defineProps({ posts: Array, blocks: Array, canBlock: Boolean });
const block = reactive({});
const of = (id) => (block[id] ??= { reason: '', days: '' });
const decide = (post, action) => router.post(`/admin/reports/${post.id}`, { action, ...of(post.id) }, { preserveScroll: true });
const unblock = (row) => router.post(`/admin/blocks/${row.id}/lift`, {}, { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Reported Posts">
        <p v-if="!posts.length" class="co-empty">No reports are waiting.</p>
        <Card v-for="post in posts" :key="post.id" :title="`${post.author} · ${post.at}`">
            <p data-no-translate>{{ post.body }}</p>
            <p v-if="post.place" class="subtle" data-no-translate>{{ post.place }}</p>
            <ul><li v-for="(r, i) in post.reports" :key="i"><strong>{{ r.by }}</strong>: {{ r.reason }}</li></ul>
            <span class="co-row-actions">
                <button type="button" class="btn co-small ghost" @click="decide(post, 'dismissed')">Keep post</button>
                <button type="button" class="btn co-small" @click="decide(post, 'post_removed')">Remove post</button>
            </span>
            <form v-if="canBlock" class="op-row" @submit.prevent="decide(post, 'user_blocked')">
                <input v-model="of(post.id).reason" class="op-input" placeholder="Reason for blocking the author" maxlength="500" required>
                <input v-model="of(post.id).days" class="op-input" type="number" min="1" max="365" placeholder="Days (empty = until lifted)">
                <button class="btn co-small ghost">Remove &amp; block</button>
            </form>
        </Card>
        <Card title="Blocked users">
            <DataTable v-slot="{ row }" :headers="['User', 'Reason', 'Until', 'Action']" :rows="blocks" empty="Nobody is blocked.">
                <td>{{ row.user }}</td><td>{{ row.reason }}</td><td>{{ row.until || 'Until lifted' }}</td>
                <td><button v-if="canBlock" type="button" class="btn co-small ghost" @click="unblock(row)">Unblock</button></td>
            </DataTable>
        </Card>
    </AdminLayout>
</template>
