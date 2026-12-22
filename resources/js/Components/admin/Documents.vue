<script setup>
import { Link } from '@inertiajs/vue3';
import DataTable from '../ui/DataTable.vue';
import Badge from '../ui/Badge.vue';
import { decide } from './decide';

// showOwner adds whose paper it is, for the list that spans every profile.
const props = defineProps({ documents: Array, showOwner: Boolean });
const tone = (status) => ({ Verified: 'green', Rejected: 'red' })[status] ?? 'yellow';
const headers = ['Document', ...(props.showOwner ? ['Belongs to'] : []), 'Number', 'Valid upto', 'Status', 'Action'];
</script>

<template>
    <DataTable v-slot="{ row }" :headers="headers" :rows="documents" empty="No documents.">
        <td><strong>{{ row.type }}</strong><br><small>{{ row.file }} · v{{ row.version }}</small></td>
        <td v-if="showOwner">
            <strong><Link v-if="row.link" :href="row.link" data-no-translate>{{ row.owner }}</Link><span v-else data-no-translate>{{ row.owner }}</span></strong>
            <br><small>{{ row.account }}</small>
            <br><small class="doc-about">{{ { truck: '🚚', driver: '👤', company: '🏢' }[row.aboutKind] }} {{ row.about }}</small>
        </td>
        <td>{{ row.number || '—' }}</td>
        <td>{{ row.validUpto || '—' }} <Badge v-if="row.expired" tone="red">Expired</Badge></td>
        <td><Badge :tone="tone(row.status)">{{ row.status }}</Badge><template v-if="row.status === 'Rejected' && row.reason"><br><small>{{ row.reason }}</small></template></td>
        <td>
            <div class="ad-decide">
                <a class="btn co-small ghost" :href="`/admin/documents/${row.id}`" target="_blank" rel="noopener">View</a>
                <button v-if="row.status !== 'Verified'" type="button" class="btn co-small" @click="decide(`/admin/documents/${row.id}`, true, row.type)">Verify</button>
                <button v-if="row.status !== 'Rejected'" type="button" class="btn co-small ghost" @click="decide(`/admin/documents/${row.id}`, false, row.type)">Reject</button>
            </div>
        </td>
    </DataTable>
</template>

<style scoped>
.doc-about { color: #475467; font-weight: 600; }
</style>
