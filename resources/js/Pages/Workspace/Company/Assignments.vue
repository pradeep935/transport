<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import WorkspaceLayout from '../../../Layouts/WorkspaceLayout.vue';
import Card from '../../../Components/ui/Card.vue';
import Badge from '../../../Components/ui/Badge.vue';
import DataTable from '../../../Components/ui/DataTable.vue';

const props = defineProps({ drivers: Array, vehicles: Array, history: Array });
const chosen = reactive({});
const post = (driver, vehicle) => router.post('/app/company/assignments', { driver_id: driver.id, vehicle_id: vehicle }, { preserveScroll: true });
</script>

<template>
    <WorkspaceLayout title="Vehicle Assignment">
        <p class="notice">Only approved drivers and approved vehicles can be assigned. Approving a driver never assigns a vehicle automatically.</p>
        <Card title="Assign Vehicles">
            <DataTable v-slot="{ row }" :headers="['Driver', 'Current Vehicle', 'Action']" :rows="drivers" empty="No approved drivers yet.">
                <td><strong data-no-translate>{{ row.name }}</strong><br><small data-no-translate>{{ row.code }}</small></td>
                <td><strong v-if="row.vehicle" data-no-translate>{{ row.vehicle }}</strong><Badge v-else>Not assigned</Badge></td>
                <td>
                    <span class="co-row-actions">
                        <template v-if="vehicles.length">
                            <select v-model="chosen[row.id]" class="op-input" aria-label="Vehicle"><option :value="undefined" disabled>Select vehicle</option><option v-for="v in vehicles" :key="v.id" :value="v.id">{{ v.no }}</option></select>
                            <button type="button" class="btn co-small" :disabled="!chosen[row.id]" @click="post(row, chosen[row.id])">{{ row.vehicle ? 'Reassign' : 'Assign' }}</button>
                        </template>
                        <span v-else class="subtle">No approved vehicles available</span>
                        <button v-if="row.vehicle" type="button" class="btn co-small ghost" @click="post(row, null)">Remove</button>
                    </span>
                </td>
            </DataTable>
        </Card>
        <Card title="Assignment History">
            <DataTable v-slot="{ row }" :headers="['Vehicle', 'Driver', 'Assigned', 'Removed', 'By']" :rows="history" empty="No assignments yet.">
                <td>{{ row.vehicle }}</td><td>{{ row.driver }}</td><td>{{ row.assigned }}</td><td><template v-if="row.removed">{{ row.removed }}</template><Badge v-else tone="green">Current</Badge></td><td>{{ row.by }}</td>
            </DataTable>
        </Card>
    </WorkspaceLayout>
</template>
