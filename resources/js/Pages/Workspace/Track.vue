<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Chips from '../../Components/ui/Chips.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import VehicleModal from '../../Components/workspace/VehicleModal.vue';
import { day } from '../../lib/format';
import { query, send } from '../../lib/actions';

const props = defineProps({ loads: Array, vehicles: Array });
const role = computed(() => usePage().props.ws.role);
const filters = computed(() => (role.value === 'transporter' ? ['All', 'Active', 'Idle', 'Loading Point', 'Unloading Point', 'Delayed', 'Offline'] : ['All', 'Active', 'Delayed']));
const filter = ref(query('filter') ?? 'All');
const typed = ref(query('q') ?? '');
const search = ref(typed.value);
const open = ref(null);

// A transporter sees the whole fleet; the others see the trips on the road.
const source = computed(() => {
    const onRoad = props.loads.filter((l) => l.status === 'ontrip');
    if (role.value === 'transporter') {
        return props.vehicles.map((v) => ({ id: v.id, v, l: onRoad.find((l) => l.trip.vehicleNo === v.no) }));
    }
    return onRoad.map((l) => ({ id: l.id, l, v: { no: l.trip.vehicleNo, state: l.trip.delayed ? 'Delayed' : 'Active', driver: l.trip.driver, phone: l.trip.driverPhone } }));
});
const matching = computed(() => source.value.filter(({ v }) => filter.value === 'All' || v.state === filter.value));
const rows = computed(() => {
    const q = search.value.trim().toLowerCase();
    return matching.value.filter(({ v, l }) => !q || [l?.code, v.no, l?.trip.driverPhone, l?.trip.driver].join(' ').toLowerCase().includes(q));
});
// The top search also looks for loads that are not on the road, which the table does not list.
const elsewhere = computed(() => {
    const q = search.value.trim().toLowerCase();
    return q && !rows.value.length ? props.loads.filter((l) => [l.code, l.from, l.to, l.trip?.vehicleNo, l.trip?.driver, l.trip?.driverPhone].join(' ').toLowerCase().includes(q)).slice(0, 10) : [];
});
const pinStyle = (i) => ({ left: `${8 + ((i * 29) % 84)}%`, top: `${18 + ((i * 37) % 62)}%` });
</script>

<template>
    <WorkspaceLayout title="Track">
        <Chips v-model="filter" :items="filters" />
        <div class="op-map" aria-label="Map preview">
            <span>Map preview · live GPS not connected</span>
            <button v-for="({ v }, i) in matching" :key="v.no" type="button" class="op-pin" :class="{ red: ['Delayed', 'Break Down'].includes(v.state) }" :style="pinStyle(i)" @click="open = v">🚚 {{ v.no }}</button>
        </div>
        <Card title="Route / Track vehicle">
            <form class="op-row" @submit.prevent="search = typed">
                <input v-model="typed" class="op-input" placeholder="Load ID / Vehicle no. / Driver contact / Driver name" aria-label="Find a vehicle">
                <button class="btn co-small">Search</button>
            </form>
            <DataTable v-slot="{ row }" :headers="['Load ID', 'Vehicle no.', 'Driver contact', 'Driver name', 'Employee ID', 'Location (GPS)', 'Route', 'Trip started', 'Destination', 'Status', 'Trip completed']" :rows="rows" empty="No vehicle matches.">
                <td>{{ row.l?.code ?? '—' }}</td>
                <td><strong>{{ row.v.no }}</strong></td>
                <td>{{ row.l?.trip.driverPhone ?? '—' }}</td>
                <td>{{ row.l?.trip.driver ?? '—' }}</td>
                <td>{{ row.l?.trip.driverCode ?? '—' }}</td>
                <td><button type="button" class="btn co-small ghost" @click="open = row.v">Check status</button></td>
                <td><template v-if="row.l"><span class="op-bar"><i :style="{ width: `${row.l.trip.progress}%` }"></i></span><small>{{ row.l.trip.progress }}%</small></template><template v-else>—</template></td>
                <td><template v-if="row.l">{{ row.l.from }}<br><small>{{ day(row.l.trip.started) }}</small></template><template v-else>—</template></td>
                <td>{{ row.l?.to ?? '—' }}</td>
                <td><Badge v-if="row.l" :tone="row.l.trip.duty === 'Active' ? 'green' : 'yellow'">{{ row.l.trip.duty }}</Badge><Badge v-else>{{ row.v.state }}</Badge></td>
                <td><button v-if="row.l && role !== 'manufacturer'" type="button" class="btn co-small" @click="send(`/app/trips/${row.l.trip.id}/deliver`)">Mark delivered</button><template v-else>—</template></td>
            </DataTable>
            <template v-if="elsewhere.length">
                <p>Not on the road now. Open the load:</p>
                <p v-for="l in elsewhere" :key="l.id"><Link :href="`/app/loads/${l.id}`">{{ l.code }} · {{ l.from }} → {{ l.to }}</Link></p>
            </template>
        </Card>
        <VehicleModal v-if="open" :vehicle="open" :editable="role === 'transporter'" @close="open = null" />
    </WorkspaceLayout>
</template>
