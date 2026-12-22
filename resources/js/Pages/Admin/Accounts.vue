<script setup>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';
import { choices } from '../../lib/options';

const props = defineProps({ list: Object, status: Number, search: String, type: Number, perPage: Number, types: Array, tabs: Array, vehicleCount: Number });
const tone = (id) => ({ 5: 'green', 4: 'red', 6: 'red' })[id] ?? 'yellow';
const selects = [
    { param: 'status', label: 'Status', value: props.status, default: 2, options: props.tabs.map(([id, name, count]) => [id, `${name} (${count})`]) },
    { param: 'type', label: 'Account type', value: props.type, default: 0, options: choices(props.types, 'All types') },
];
</script>

<template>
    <AdminLayout title="Registrations">
        <p class="notice">Everyone who signed up on Wheeltrack appears here. Choose a status to see who needs a decision, then press <b>Review</b> to check their documents and approve or reject.</p>
        <p v-if="vehicleCount" class="notice">{{ vehicleCount }} vehicle(s) of approved accounts are waiting. <Link href="/admin/vehicles">Review vehicles</Link></p>
        <Card :title="`Accounts (${list.total})`">
            <FilterBar url="/admin/accounts" :selects="selects" :q="search" :per-page="perPage" placeholder="Starts with name, or full ID" />
            <DataTable v-slot="{ row }" :headers="['Name', 'Wheeltrack ID', 'Account type', 'Status', 'Last change', 'Action']" :rows="list.data" empty="No accounts match these filters.">
                <td><strong>{{ row.name }}</strong></td>
                <td>{{ row.code }}</td>
                <td>{{ row.type }}</td>
                <td><Badge :tone="tone(row.statusId)">{{ row.status }}</Badge></td>
                <td>{{ row.updated }}</td>
                <td><Link class="btn co-small" :href="`/admin/accounts/${row.id}`">Review</Link></td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
