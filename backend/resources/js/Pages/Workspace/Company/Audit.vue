<script setup>
import { Link } from '@inertiajs/vue3';
import WorkspaceLayout from '../../../Layouts/WorkspaceLayout.vue';
import Card from '../../../Components/ui/Card.vue';
import DataTable from '../../../Components/ui/DataTable.vue';

defineProps({ type: String, entries: Array });
const types = [['', 'All'], ['organizations', 'Profile'], ['organization_members', 'Representatives'], ['documents', 'Documents'], ['vehicles', 'Vehicles'], ['driver_associations', 'Drivers'], ['loads', 'Loads'], ['trips', 'Trips']];
</script>

<template>
    <WorkspaceLayout title="Audit Log">
        <Card title="Audit Log">
            <nav class="co-filter" aria-label="Filter"><Link v-for="[key, name] in types" :key="key" :class="{ active: key === type }" :href="key ? `/app/company/audit?type=${key}` : '/app/company/audit'">{{ name }}</Link></nav>
            <DataTable v-slot="{ row }" :headers="['Time', 'User', 'What happened']" :rows="entries" empty="No activity yet.">
                <td>{{ row.at }}</td><td data-no-translate>{{ row.user }}</td><td>{{ row.action }}</td>
            </DataTable>
        </Card>
    </WorkspaceLayout>
</template>
