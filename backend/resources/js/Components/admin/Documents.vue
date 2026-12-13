<script setup>
import DataTable from '../ui/DataTable.vue';
import Badge from '../ui/Badge.vue';

defineProps({ documents: Array, selectable: Boolean });
// IDs of the files the applicant has to upload again.
const rejected = defineModel({ type: Array, default: () => [] });
const tone = (status) => ({ Verified: 'green', Rejected: 'red' })[status] ?? 'yellow';
</script>

<template>
    <DataTable v-slot="{ row }" :headers="['Document', 'Number', 'Valid upto', 'Status', 'File', ...(selectable ? ['Ask again'] : [])]" :rows="documents" empty="No documents.">
        <td><strong>{{ row.type }}</strong><br><small>{{ row.file }} · v{{ row.version }}</small></td>
        <td>{{ row.number || '—' }}</td>
        <td>{{ row.validUpto || '—' }} <Badge v-if="row.expired" tone="red">Expired</Badge></td>
        <td><Badge :tone="tone(row.status)">{{ row.status }}</Badge></td>
        <td><a class="btn co-small ghost" :href="`/admin/documents/${row.id}`" target="_blank" rel="noopener">View</a></td>
        <td v-if="selectable"><input v-model="rejected" type="checkbox" :value="row.id" :aria-label="`Ask for ${row.type} again`"></td>
    </DataTable>
</template>
