<script setup>
import DataTable from '../ui/DataTable.vue';
import Badge from '../ui/Badge.vue';
import { decide } from './decide';

defineProps({ checks: Array });
const tone = (status) => ({ Verified: 'green', Failed: 'red' })[status] ?? 'yellow';
</script>

<template>
    <DataTable v-slot="{ row }" :headers="['Check', 'Number', 'How', 'Status', 'Action']" :rows="checks" empty="No KYC numbers on this profile.">
        <td><strong>{{ row.name }}</strong></td>
        <td data-no-translate>{{ row.number }}</td>
        <td>{{ row.by }}</td>
        <td><Badge :tone="tone(row.status)">{{ row.status }}</Badge><template v-if="row.verifiedOn"><br><small>{{ row.verifiedOn }}</small></template></td>
        <td>
            <div class="ad-decide">
                <button v-if="!row.verified" type="button" class="btn co-small" @click="decide(`/admin/verifications/${row.id}`, true, row.name)">Verify</button>
                <button v-if="row.status !== 'Failed'" type="button" class="btn co-small ghost" @click="decide(`/admin/verifications/${row.id}`, false, row.name)">Fail</button>
            </div>
        </td>
    </DataTable>
</template>
