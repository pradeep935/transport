<script setup>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';
import { choices } from '../../lib/options';
import { money } from '../../lib/format';

const props = defineProps({ list: Object, filters: Object, tabs: Array, truckTypes: Array, perPage: Number });
const tone = (id) => ({ 2: 'yellow', 4: 'yellow', 6: 'red', 7: 'red' })[id] ?? 'green';
const selects = [
    { param: 'status', label: 'Status', value: props.filters.status, default: 0, options: props.tabs.map(([id, name, count]) => [id, `${name} (${count})`]) },
    { param: 'truck_type', label: 'Truck needed', value: props.filters.truckType, default: 0, options: choices(props.truckTypes, 'All truck types') },
];
const keep = { ...(props.filters.month ? { month: props.filters.month } : {}), ...(props.filters.bids ? { bids: 'pending' } : {}) };
</script>

<template>
    <AdminLayout title="Loads">
        <p class="notice">Every load posted on Wheeltrack. Filter by status or truck type, then press <b>Open</b> to see its bids and trip.</p>
        <p v-if="filters.month || filters.bids" class="notice">
            <span v-if="filters.month">Posted in {{ filters.month }}.</span>
            <span v-if="filters.bids">Loads with pending bids.</span>
            <Link href="/admin/loads">Show all</Link>
        </p>
        <Card :title="`Loads (${list.total})`">
            <FilterBar url="/admin/loads" :selects="selects" :q="filters.q" :per-page="perPage" :keep="keep" placeholder="Load code or company" />
            <DataTable v-slot="{ row }" :headers="['Load', 'Posted by', 'Route', 'Amount', 'Bids', 'Status', 'Action']" :rows="list.data" empty="No loads match these filters.">
                <td><strong data-no-translate>{{ row.code }}</strong><br><small data-no-translate>{{ row.date }}</small></td>
                <td data-no-translate>{{ row.by }}</td>
                <td data-no-translate>{{ row.route }}</td>
                <td data-no-translate>{{ money(row.amount) }}</td>
                <td data-no-translate>{{ row.bids }}</td>
                <td><Badge :tone="tone(row.statusId)">{{ row.status }}</Badge></td>
                <td><Link class="btn co-small" :href="`/admin/loads/${row.id}`">Open</Link></td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
