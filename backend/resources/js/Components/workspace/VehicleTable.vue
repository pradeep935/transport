<script setup>
import { computed, ref } from 'vue';
import DataTable from '../ui/DataTable.vue';
import Badge from '../ui/Badge.vue';
import VehicleModal from './VehicleModal.vue';
import { money } from '../../lib/format';
import { send } from '../../lib/actions';

const props = defineProps({ vehicles: Array, filter: String, markable: Boolean });
const open = ref(null);
const shown = computed(() => props.vehicles.filter((v) => props.filter === 'All' || v.state === props.filter));
const headers = computed(() => ['Vehicle no.', 'Manufacturer', 'Driver on trip', 'Contact', 'Advance collected', 'Total amount', 'Status', 'GPS', ...(props.markable ? ['Mark delivered'] : [])]);
const tone = (state) => (['Delayed', 'Break Down'].includes(state) ? 'red' : ['Active', 'Delivered Today'].includes(state) ? 'green' : 'yellow');
</script>

<script>
export const VEHICLE_FILTERS = ['All', 'Active', 'Inactive', 'Idle', 'Loading Point', 'Unloading Point', 'Delivered Today', 'Delayed', 'Break Down', 'Assigned Today', 'Holding', 'Offline'];
</script>

<template>
    <DataTable v-slot="{ row }" :headers="headers" :rows="shown" empty="No vehicles in this status.">
        <td><strong>{{ row.no }}</strong><br><small>{{ row.type }}</small><template v-if="row.approval"><br><Badge tone="yellow">{{ row.approval }}</Badge></template></td>
        <td>{{ row.maker || '—' }}</td>
        <td>{{ row.driver || '—' }}</td>
        <td>{{ row.phone || '—' }}</td>
        <td>{{ row.advance === null ? '—' : money(row.advance) }}</td>
        <td>{{ row.amount === null ? '—' : money(row.amount) }}</td>
        <td><Badge :tone="tone(row.state)">{{ row.state }}</Badge></td>
        <td><button type="button" class="btn co-small ghost" @click="open = row">Check status</button></td>
        <td v-if="markable">
            <button v-if="row.deliverTrip" type="button" class="btn co-small" @click="send(`/app/trips/${row.deliverTrip}/deliver`)">Yes</button>
            <Badge v-else>{{ row.delivered ? 'Yes' : 'No' }}</Badge>
        </td>
    </DataTable>
    <VehicleModal v-if="open" :vehicle="open" editable @close="open = null" />
</template>
