<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import Chips from '../../Components/ui/Chips.vue';
import Badge from '../../Components/ui/Badge.vue';
import Specs from '../../Components/ui/Specs.vue';
import Modal from '../../Components/ui/Modal.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import VehicleTable, { VEHICLE_FILTERS } from '../../Components/workspace/VehicleTable.vue';
import AddVehicle from '../../Components/workspace/AddVehicle.vue';
import { query } from '../../lib/actions';

const props = defineProps({ vehicles: Array, drivers: Array, requests: Array, documents: Array, options: Object });
const items = computed(() => [['vehicles', 'Vehicle Management', props.vehicles.length], ['drivers', 'Driver Management', props.drivers.length], ['requests', 'People Requests', props.requests.length], ['documents', 'Documents']]);
const tab = ref(items.value.some(([k]) => k === query('tab')) ? query('tab') : 'vehicles');
const vehicleFilter = ref(query('filter') ?? 'All');
const driverFilter = ref('All Drivers');
const drivers = computed(() => props.drivers.filter((d) => ({ 'Active Drivers': !d.inactive && !d.onLeave, 'Inactive Drivers': d.inactive, 'On Leave': d.onLeave, 'All Drivers': true })[driverFilter.value]));
const open = ref(null);

const add = useForm({ mobile: '', otp: '' });
const sendOtp = () => add.post('/app/drivers/otp', { preserveScroll: true });
const addDriver = () => add.post('/app/drivers', { preserveScroll: true, onSuccess: () => add.reset() });
const decide = (row, accept) => router.post(`/app/driver-requests/${row.request}`, { accept }, { preserveScroll: true });
const documentOf = (vehicle, code) => props.documents.find((d) => d.vehicle_id === vehicle.id && d.code === code);

// Dates are Y-m-d, so they compare as text.
function state(document) {
    const today = usePage().props.ws.today;
    const soon = new Date(Date.parse(today) + 30 * 864e5).toISOString().slice(0, 10);
    if (document.valid_upto && document.valid_upto < today) return ['red', 'Expired'];
    return document.valid_upto && document.valid_upto <= soon ? ['yellow', 'Expiring soon'] : ['green', 'Uploaded'];
}
</script>

<template>
    <WorkspaceLayout title="Fleet Management">
        <Tabs v-model="tab" base="/app/fleet" :items="items" />

        <template v-if="tab === 'drivers'">
            <Card title="Drivers">
                <Chips v-model="driverFilter" :items="['Active Drivers', 'Inactive Drivers', 'All Drivers', 'On Leave']" />
                <DataTable v-slot="{ row }" :headers="['Name', 'Contact', 'Employee ID', 'Preferred location', 'Status', 'Check status']" :rows="drivers" empty="No drivers yet.">
                    <td>{{ row.name }}</td><td>{{ row.phone }}</td><td>{{ row.code }}</td><td>{{ row.preferred || '—' }}</td>
                    <td><Badge :tone="row.inactive || row.onLeave ? 'yellow' : 'green'">{{ row.duty }}</Badge> <Badge v-if="!row.activated" tone="yellow">Not activated by Wheeltrack</Badge></td>
                    <td><button type="button" class="btn co-small ghost" @click="open = row">Check status</button></td>
                </DataTable>
            </Card>
            <Card title="Add Driver">
                <p class="subtle">The driver must be registered on Wheeltrack. The OTP goes to their phone, which is their consent.</p>
                <form class="op-form" @submit.prevent="addDriver">
                    <div class="op-grid">
                        <label class="op-field"><span>Contact number</span><span class="op-row"><input v-model="add.mobile" class="op-input" required pattern="[6-9][0-9]{9}" maxlength="10" inputmode="numeric" title="10 digit mobile number"><button type="button" class="btn co-small ghost" @click="sendOtp">Send OTP</button></span></label>
                        <label class="op-field"><span>OTP</span><input v-model="add.otp" required maxlength="6" inputmode="numeric" autocomplete="one-time-code"></label>
                    </div>
                    <button class="btn co-small" :disabled="add.processing">Verify &amp; Add</button>
                </form>
            </Card>
        </template>

        <Card v-else-if="tab === 'requests'" title="People requests">
            <DataTable v-slot="{ row }" :headers="['Name', 'Contact', 'City of birth', 'Preferred location', 'Licence verified', 'Accept / Reject']" :rows="requests" empty="No pending requests.">
                <td>{{ row.name }}</td><td>{{ row.phone }}</td><td>{{ row.birthCity || '—' }}</td><td>{{ row.preferred || '—' }}</td>
                <td><Badge :tone="row.licence ? 'green' : 'red'">{{ row.licence ? 'Yes' : 'No' }}</Badge></td>
                <td>
                    <button type="button" class="btn co-small" @click="decide(row, true)">Accept</button>
                    <button type="button" class="btn co-small ghost" @click="decide(row, false)">Reject</button>
                </td>
            </DataTable>
        </Card>

        <Card v-else-if="tab === 'documents'" title="Vehicle documents">
            <DataTable v-slot="{ row }" :headers="['Vehicle no.', 'RC', 'Insurance', 'Fitness', 'PUC']" :rows="vehicles" empty="No vehicles yet.">
                <td><strong>{{ row.no }}</strong></td>
                <td v-for="code in ['rc', 'insurance', 'fitness', 'puc']" :key="code">
                    <a v-if="documentOf(row, code)" :href="`/app/documents/${documentOf(row, code).id}`"><Badge :tone="state(documentOf(row, code))[0]">{{ state(documentOf(row, code))[1] }}</Badge></a>
                    <Badge v-else tone="red">Missing</Badge>
                </td>
            </DataTable>
        </Card>

        <template v-else>
            <Card title="Vehicles">
                <Chips v-model="vehicleFilter" :items="VEHICLE_FILTERS" />
                <VehicleTable :vehicles="vehicles" :filter="vehicleFilter" />
            </Card>
            <Card title="Add Vehicle"><AddVehicle :options="options" /></Card>
        </template>

        <Modal v-if="open" @close="open = null">
            <h2>{{ open.name }}</h2>
            <Specs :rows="[['Duty status', open.duty], ['Current trip', open.current || 'None'], ['Licence', open.licence ? 'Verified' : 'Not verified'], ['Contact', open.phone]]" />
        </Modal>
    </WorkspaceLayout>
</template>
