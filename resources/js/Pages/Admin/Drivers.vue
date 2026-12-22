<script setup>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Badge from '../../Components/ui/Badge.vue';
import Pager from '../../Components/ui/Pager.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';

const props = defineProps({ list: Object, search: String, status: Number, works: String, statuses: Array, perPage: Number });
const tone = (status) => ({ Approved: 'green', Rejected: 'red', Suspended: 'red' })[status] ?? 'yellow';
const selects = [
    { param: 'status', label: 'Status', value: props.status, default: 0, options: [[0, 'All statuses'], ...props.statuses] },
    { param: 'works', label: 'Driver type', value: props.works, default: '', options: [['', 'All drivers'], ['owner', 'Owner driver'], ['company', 'Company driver']] },
];
</script>

<template>
    <AdminLayout title="Drivers">
        <p class="notice">All drivers. An owner driver drives their own truck; a company driver works for a transporter. Press <b>Open</b> to see documents and approve.</p>
        <Card :title="`Drivers (${list.total})`">
            <FilterBar url="/admin/drivers" :selects="selects" :q="search" :per-page="perPage" placeholder="Name, ID or mobile" />
            <DataTable v-slot="{ row }" :headers="['Name', 'Driver ID', 'Mobile', 'Works with', 'Status', 'Action']" :rows="list.data" empty="No drivers match these filters.">
                <td><strong data-no-translate>{{ row.name }}</strong></td>
                <td data-no-translate>{{ row.code }}</td>
                <td><a :href="`tel:${row.mobile}`" data-no-translate>{{ row.mobile }}</a></td>
                <td>{{ row.works }}</td>
                <td><Badge :tone="tone(row.status)">{{ row.status }}</Badge></td>
                <td><Link class="btn co-small" :href="row.link">Open</Link></td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
