<script setup>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Badge from '../../Components/ui/Badge.vue';
import Pager from '../../Components/ui/Pager.vue';
import ListFilters from '../../Components/admin/ListFilters.vue';

defineProps({ list: Object, search: String });
const tone = (status) => ({ Approved: 'green', Rejected: 'red', Suspended: 'red' })[status] ?? 'yellow';
</script>

<template>
    <AdminLayout title="Drivers">
        <ListFilters :key="search" url="/admin/drivers" :search="search" placeholder="Search name, ID or mobile" />
        <Card title="Drivers">
            <DataTable v-slot="{ row }" :headers="['Name', 'Driver ID', 'Mobile', 'Works with', 'Status', 'Action']" :rows="list.data" empty="Nothing in this list.">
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
