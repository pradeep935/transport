<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';

const props = defineProps({ list: Object, status: Number, search: String, tabs: Array, vehicleCount: Number });
const query = ref(props.search);
const find = () => router.get('/admin/accounts', { status: props.status, q: query.value }, { preserveState: true });
</script>

<template>
    <AdminLayout title="Registrations">
        <nav class="co-filter op-tabs">
            <Link v-for="[id, name, count] in tabs" :key="id" :href="`/admin/accounts?status=${id}`" :class="{ active: id === status }">{{ name }} ({{ count }})</Link>
        </nav>
        <p v-if="vehicleCount" class="notice">{{ vehicleCount }} vehicle(s) of approved accounts are waiting. <Link href="/admin/vehicles">Review vehicles</Link></p>
        <Card title="Accounts">
            <template #head><form class="op-search" @submit.prevent="find"><input v-model="query" placeholder="Search name or ID" aria-label="Search"></form></template>
            <DataTable v-slot="{ row }" :headers="['Name', 'Wheeltrack ID', 'Type', 'Last change', 'Action']" :rows="list.data" empty="Nothing in this list.">
                <td><strong>{{ row.name }}</strong></td>
                <td>{{ row.code }}</td>
                <td>{{ row.type }}</td>
                <td>{{ row.updated }}</td>
                <td><Link class="btn co-small" :href="`/admin/accounts/${row.id}`">Open</Link></td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
