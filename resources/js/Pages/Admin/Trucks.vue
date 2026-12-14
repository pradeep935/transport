<script setup>
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import ListFilters from '../../Components/admin/ListFilters.vue';

defineProps({ list: Object, filters: Object, tabs: Array, waiting: Number, canSuspend: Boolean });
const tone = (id) => ({ 5: 'green', 4: 'red', 6: 'red' })[id] ?? 'yellow';
const toggle = (row) => confirm(`${row.approvalId === 6 ? 'Restore' : 'Suspend'} truck ${row.number}?`) && router.post(`/admin/trucks/${row.id}/toggle`, {}, { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Trucks">
        <ListFilters :key="`${filters.work}-${filters.q}`" url="/admin/trucks" param="work" :tabs="tabs" :active="filters.work" :search="filters.q" placeholder="Search truck or owner" />
        <p v-if="waiting" class="notice">{{ waiting }} truck(s) are waiting for approval. <Link href="/admin/vehicles">Review them</Link></p>
        <Card title="Trucks">
            <DataTable v-slot="{ row }" :headers="['Truck number', 'Owner', 'Type', 'Right now', 'Approval', 'Action']" :rows="list.data" empty="Nothing in this list.">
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
