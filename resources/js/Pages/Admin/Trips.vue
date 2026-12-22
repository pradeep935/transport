<script setup>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';
import { money } from '../../lib/format';

const props = defineProps({ list: Object, state: String, search: String, states: Object, perPage: Number });
const selects = [{ param: 'state', label: 'Trip status', value: props.state, default: '', options: Object.entries(props.states) }];
</script>

<template>
    <AdminLayout title="Trips & Payments">
        <p class="notice">Every trip with what was agreed, what has been received and what is still due. Choose <b>Payment due</b> to see trips that still need money, then press <b>Open</b> for details.</p>
        <Card :title="`Trips (${list.total})`">
            <FilterBar url="/admin/trips" :selects="selects" :q="search" :per-page="perPage" placeholder="Load code or carrier" />
            <DataTable v-slot="{ row }" :headers="['Load', 'Carrier', 'Truck', 'Driver', 'Status', 'Agreed', 'Received', 'Due', 'Action']" :rows="list.data" empty="No trips match these filters.">
                <td><strong data-no-translate>{{ row.load }}</strong></td>
                <td data-no-translate>{{ row.carrier }}</td>
                <td data-no-translate>{{ row.truck }}</td>
                <td data-no-translate>{{ row.driver }}</td>
                <td>{{ row.status }}</td>
                <td data-no-translate>{{ money(row.agreed) }}</td>
                <td data-no-translate>{{ money(row.received) }}</td>
                <td data-no-translate>{{ money(Math.max(0, row.agreed - row.received)) }}</td>
                <td><Link class="btn co-small" :href="`/admin/loads/${row.loadId}`">Open</Link></td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
