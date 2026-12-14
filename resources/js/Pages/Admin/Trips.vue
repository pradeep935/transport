<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import ListFilters from '../../Components/admin/ListFilters.vue';
import { money } from '../../lib/format';

const props = defineProps({ list: Object, state: String, search: String, states: Object });
const tabs = computed(() => Object.entries(props.states));
</script>

<template>
    <AdminLayout title="Trips & Payments">
        <ListFilters :key="`${state}-${search}`" url="/admin/trips" param="state" :tabs="tabs" :active="state" :search="search" placeholder="Search load or carrier" />
        <Card title="Trips">
            <DataTable v-slot="{ row }" :headers="['Load', 'Carrier', 'Truck', 'Driver', 'Status', 'Agreed', 'Received', 'Due', 'Action']" :rows="list.data" empty="Nothing in this list.">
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
