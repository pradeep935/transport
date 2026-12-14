<script setup>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import ListFilters from '../../Components/admin/ListFilters.vue';
import { money } from '../../lib/format';

defineProps({ list: Object, filters: Object, tabs: Array });
const tone = (id) => ({ 2: 'yellow', 4: 'yellow', 6: 'red', 7: 'red' })[id] ?? 'green';
</script>

<template>
    <AdminLayout title="Loads">
        <ListFilters :key="`${filters.status}-${filters.q}`" url="/admin/loads" param="status" :tabs="tabs" :active="filters.status" :search="filters.q" placeholder="Search load or company" />
        <p v-if="filters.month || filters.bids" class="notice">
            <span v-if="filters.month">Posted in {{ filters.month }}.</span>
            <span v-if="filters.bids">Loads with pending bids.</span>
            <Link href="/admin/loads">Show all</Link>
        </p>
        <Card title="Loads">
            <DataTable v-slot="{ row }" :headers="['Load', 'Posted by', 'Route', 'Amount', 'Bids', 'Status', 'Action']" :rows="list.data" empty="Nothing in this list.">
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
