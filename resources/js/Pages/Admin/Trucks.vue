<script setup>
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';
import { choices } from '../../lib/options';

const props = defineProps({ list: Object, filters: Object, tabs: Array, truckTypes: Array, approvals: Array, perPage: Number, waiting: Number, canSuspend: Boolean });
const tone = (id) => ({ 5: 'green', 4: 'red', 6: 'red' })[id] ?? 'yellow';
const selects = [
    { param: 'work', label: 'Right now', value: props.filters.work, default: 0, options: props.tabs.map(([id, name, count]) => [id, `${name} (${count})`]) },
    { param: 'approval', label: 'Approval', value: props.filters.approval, default: 0, options: [[0, 'All approvals'], ...props.approvals] },
    { param: 'type', label: 'Truck type', value: props.filters.type, default: 0, options: choices(props.truckTypes, 'All truck types') },
];
const toggle = (row) => confirm(`${row.approvalId === 6 ? 'Restore' : 'Suspend'} truck ${row.number}?`) && router.post(`/admin/trucks/${row.id}/toggle`, {}, { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Trucks">
        <p class="notice">All trucks on Wheeltrack. "Right now" shows whether a truck is free or on a trip; "Approval" shows whether we have approved it.</p>
        <p v-if="waiting" class="notice">{{ waiting }} truck(s) are waiting for approval. <Link href="/admin/vehicles">Review them</Link></p>
        <Card :title="`Trucks (${list.total})`">
            <FilterBar url="/admin/trucks" :selects="selects" :q="filters.q" :per-page="perPage" placeholder="Truck number or owner" />
            <DataTable v-slot="{ row }" :headers="['Truck number', 'Owner', 'Type', 'Right now', 'Approval', 'Action']" :rows="list.data" empty="No trucks match these filters.">
                <td><strong data-no-translate>{{ row.number }}</strong></td>
                <td><Link :href="`/admin/accounts/${row.partyId}`" data-no-translate>{{ row.owner }}</Link></td>
                <td>{{ row.type }}</td>
                <td>{{ row.work }}</td>
                <td><Badge :tone="tone(row.approvalId)">{{ row.approval }}</Badge></td>
                <td>
                    <button v-if="canSuspend && (row.approvalId === 5 || row.approvalId === 6)" type="button" class="btn co-small ghost" @click="toggle(row)">{{ row.approvalId === 6 ? 'Restore' : 'Suspend' }}</button>
                    <Link v-else-if="row.approvalId === 2" class="btn co-small" href="/admin/vehicles">Review</Link>
                    <span v-else>—</span>
                </td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
