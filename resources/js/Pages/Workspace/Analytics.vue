<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import Chips from '../../Components/ui/Chips.vue';
import Kpi from '../../Components/ui/Kpi.vue';
import Pie from '../../Components/ui/Pie.vue';
import Specs from '../../Components/ui/Specs.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import PeriodPicker from '../../Components/workspace/PeriodPicker.vue';
import VehicleTable, { VEHICLE_FILTERS } from '../../Components/workspace/VehicleTable.vue';
import { money } from '../../lib/format';
import { inPeriod } from '../../lib/period';
import { query } from '../../lib/actions';

const props = defineProps({ loads: Array, vehicles: Array, drivers: Array, expenses: Number, fuelLitres: Number, expenseTypes: Array });

const expense = useForm({ trip: '', expense_type_id: '', amount: '', litres: '' });
const carried = computed(() => props.loads.filter((l) => l.trip && l.trip.started));
const addExpense = () => expense.post(`/app/trips/${expense.trip}/expenses`, { preserveScroll: true, onSuccess: () => expense.reset() });
const ws = computed(() => usePage().props.ws);
const maker = computed(() => ws.value.role === 'manufacturer');
const items = computed(() => (maker.value ? [['overview', 'Overview'], ['money', 'Spend & Outstanding']] : [['overview', 'Performance'], ['money', 'Revenue & Profit'], ['vehicles', 'All Vehicles'], ['drivers', 'Drivers']]));
const tab = ref(items.value.some(([k]) => k === query('tab')) ? query('tab') : 'overview');
const period = reactive({ name: 'Yearly', from: '', to: '' });
const filter = ref('All');

const trips = computed(() => props.loads.filter((l) => ['delivered', 'ontrip'].includes(l.status) && l.trip && inPeriod(l.trip.deliveredOn || l.trip.started, period, ws.value.today)));
const totals = computed(() => {
    const sum = (fn) => trips.value.reduce((n, l) => n + fn(l), 0);
    const revenue = sum((l) => l.amount);
    return [
        [maker.value ? 'Total freight spend' : 'Total earning / revenue', money(revenue)],
        [maker.value ? 'Advance paid' : 'Total advance collected', money(sum((l) => (l.trip.advanceDone ? l.advance || 0 : 0)))],
        ['Total outstanding', money(sum((l) => l.trip.outstanding))],
        ...(maker.value ? [] : [['Recorded expenses', money(props.expenses)], ['Total profit', money(revenue - props.expenses)]]),
    ];
});

const percent = (part, whole) => (whole ? Math.round((part * 100) / whole) : null);
const delivered = computed(() => props.loads.filter((l) => l.status === 'delivered' && l.trip));
const onTime = computed(() => percent(delivered.value.filter((l) => l.trip.deliveredOn <= l.eta).length, delivered.value.length));
const late = computed(() => props.loads.filter((l) => l.status === 'ontrip' && l.trip.delayed));
const count = (status) => props.loads.filter((l) => l.status === status).length;
const withBids = computed(() => percent(props.loads.filter((l) => l.bidCount).length, props.loads.length));
const utilization = computed(() => percent(props.vehicles.filter((v) => !['Idle', 'Inactive', 'Break Down', 'Holding'].includes(v.state)).length, props.vehicles.length));
</script>

<template>
    <WorkspaceLayout title="Analytical Dashboard">
        <Tabs v-model="tab" base="/app/analytics" :items="items" />

        <Card v-if="tab === 'money'" :title="`Totals · ${period.name}`">
            <PeriodPicker v-model="period" />
            <div class="db-kpis op-kpis"><Kpi v-for="[label, value] in totals" :key="label" :label="label" :value="value" icon="rupee" /></div>
            <DataTable v-slot="{ row }" :headers="['Vehicle no.', 'Load ID', 'Emp ID', 'Trip starting point', 'Destination', 'Delivered', maker ? 'Amount' : 'Total earning']" :rows="trips" empty="No trips in this period.">
                <td>{{ row.trip.vehicleNo }}</td><td>{{ row.code }}</td><td>{{ row.trip.driverCode || '—' }}</td><td>{{ row.from }}</td><td>{{ row.to }}</td>
                <td><Badge :tone="row.status === 'delivered' ? 'green' : 'yellow'">{{ row.status === 'delivered' ? 'Yes' : 'No' }}</Badge></td>
                <td>{{ money(row.amount) }}</td>
            </DataTable>
        </Card>

        <Card v-else-if="tab === 'vehicles'" title="All vehicles">
            <Chips v-model="filter" :items="VEHICLE_FILTERS" />
            <VehicleTable :vehicles="vehicles" :filter="filter" markable />
        </Card>

        <Card v-else-if="tab === 'drivers'" title="Driver performance">
            <template #head><Link class="btn co-small ghost" href="/app/fleet?tab=drivers">Manage drivers</Link></template>
            <DataTable v-slot="{ row }" :headers="['Name', 'Contact', 'Trips', 'On time', 'Status']" :rows="drivers" empty="No drivers yet.">
                <td>{{ row.name }}</td><td>{{ row.phone }}</td><td>{{ row.trips }}</td><td>{{ row.onTime === null ? '—' : `${row.onTime}%` }}</td>
                <td><Badge :tone="row.inactive || row.onLeave ? 'yellow' : 'green'">{{ row.duty }}</Badge></td>
            </DataTable>
        </Card>

        <div v-else class="db-grid">
            <Card title="On-time delivery">
                <Pie :percent="onTime" label="Delivered on time" />
                <DataTable v-slot="{ row }" :headers="['Vehicle no.', 'Status']" :rows="late" empty="No delayed vehicle.">
                    <td>{{ row.trip.vehicleNo }}</td><td><Badge tone="red">Delayed</Badge></td>
                </DataTable>
            </Card>
            <Card v-if="maker" title="Shipments">
                <Pie :percent="withBids" label="Loads that received a bid" />
                <Specs :rows="[['Loads posted', loads.length], ['Delivered', count('delivered')], ['In transit', count('ontrip')], ['Cancelled', count('cancelled')]]" />
            </Card>
            <template v-else>
                <Card title="Fleet utilization"><Pie :percent="utilization" label="Vehicles earning today" /></Card>
                <Card title="Fuel utilization"><p v-if="fuelLitres"><strong>{{ fuelLitres }}</strong> litres recorded</p><Pie v-else :percent="null" label="Needs fuel entries" /></Card>
                <Card title="Empty KM"><Pie :percent="null" label="Needs GPS tracking" /></Card>
            </template>
        </div>
        <Card v-if="!maker && carried.length" title="Add trip expense">
            <form class="op-form" @submit.prevent="addExpense">
                <div class="op-grid">
                    <label class="op-field"><span>Load</span><select v-model="expense.trip" class="op-input" required><option value="" disabled>Select</option><option v-for="l in carried" :key="l.trip.id" :value="l.trip.id">{{ l.code }} · {{ l.from }} → {{ l.to }}</option></select></label>
                    <label class="op-field"><span>Expense</span><select v-model="expense.expense_type_id" class="op-input" required><option value="" disabled>Select</option><option v-for="t in expenseTypes" :key="t.id" :value="t.id">{{ t.name }}</option></select></label>
                    <label class="op-field"><span>Amount (₹)</span><input v-model="expense.amount" class="op-input" type="number" min="1" step="0.01" required></label>
                    <label class="op-field"><span>Litres (for fuel)</span><input v-model="expense.litres" class="op-input" type="number" min="0" step="0.01"></label>
                </div>
                <button class="btn co-small" :disabled="expense.processing">Add expense</button>
            </form>
        </Card>
    </WorkspaceLayout>
</template>
