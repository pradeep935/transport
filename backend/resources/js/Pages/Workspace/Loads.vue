<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import Badge from '../../Components/ui/Badge.vue';
import OpField from '../../Components/ui/OpField.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import LoadCells, { loadHeaders } from '../../Components/workspace/LoadCells.vue';
import StatusBadge from '../../Components/workspace/StatusBadge.vue';
import InvoiceModal from '../../Components/workspace/InvoiceModal.vue';
import PodButton from '../../Components/workspace/PodButton.vue';
import { day, money } from '../../lib/format';
import { send } from '../../lib/actions';

const props = defineProps({ tab: String, counts: Object, list: Object, filters: Object, choices: Object });
const maker = computed(() => usePage().props.ws.role === 'manufacturer');
const invoice = ref(null);

const items = computed(() => (maker.value
    ? [['posted', 'My Loads'], ['bids', 'Bids Received'], ['accepted', 'Accepted Bids'], ['completed', 'Completed']]
    : [['available', 'Available Loads'], ['bids', 'My Bids'], ['won', 'Accepted / Won'], ['completed', 'Completed'], ['return', 'Return Loads ⭐']]
).map(([key, label]) => [key, label, props.counts[key]]));
const active = ref(props.tab);
const title = computed(() => items.value.find((i) => i[0] === props.tab)[1]);

const filterKeys = [['from', 'Pickup city'], ['to', 'Drop city'], ['type', 'Load type'], ['material', 'Material'], ['vehicle', 'Vehicle type']];
const filters = reactive({ ...props.filters });
// A new filter starts again from the first page.
const apply = () => router.get('/app/loads', { tab: props.tab, ...Object.fromEntries(Object.entries(filters).filter(([, v]) => v)) }, { preserveState: true, preserveScroll: true, replace: true });
function clear() {
    Object.keys(filters).forEach((k) => (filters[k] = ''));
    apply();
}
</script>

<template>
    <WorkspaceLayout title="Loads">
        <div v-if="maker" class="op-cta"><Link class="btn co-small" href="/app/create-load">+ Create Load</Link></div>
        <Tabs v-model="active" base="/app/loads" :items="items" />
        <Card :title="title">
            <DataTable v-if="maker" v-slot="{ row }" :headers="[...loadHeaders, 'Action']" :rows="list.data" empty="No loads in this list.">
                <LoadCells :load="row" />
                <td>
                    <Link v-if="row.status === 'open'" class="btn co-small" :href="`/app/loads/${row.id}`">View bids ({{ row.pendingBids }})</Link>
                    <template v-else><StatusBadge :load="row" /><br><Link class="btn co-small ghost" :href="`/app/loads/${row.id}`">Details</Link></template>
                </td>
            </DataTable>

            <DataTable v-else-if="tab === 'bids'" v-slot="{ row }" :headers="[...loadHeaders, 'My bid', 'Action']" :rows="list.data" empty="You have not placed any bids.">
                <LoadCells :load="row" />
                <td>{{ money(row.myBid.amount) }}<br><small>Advance: {{ money(row.myBid.advance) }}</small></td>
                <td><Link class="btn co-small ghost" :href="`/app/loads/${row.id}`">Bid details</Link></td>
            </DataTable>

            <DataTable v-else-if="tab === 'won'" v-slot="{ row }" :headers="[...loadHeaders, 'Status', 'Action']" :rows="list.data" empty="Bids accepted by the manufacturer appear here.">
                <LoadCells :load="row" />
                <td><StatusBadge :load="row" /></td>
                <td>
                    <Link v-if="row.status === 'awarded'" class="btn co-small" :href="`/app/loads/${row.id}/assign`">Start Assignment</Link>
                    <Link v-else class="btn co-small ghost" :href="`/app/track?q=${row.code}`">Track</Link>
                </td>
            </DataTable>

            <DataTable v-else-if="tab === 'completed'" v-slot="{ row }" :headers="['Load ID', 'Delivered date & place', 'Pickup date & place', 'Vehicle number', 'Driver / emp code', 'Load type', 'Advance', 'Total', 'POD', 'Invoice']" :rows="list.data">
                <td>{{ row.code }}</td>
                <td>{{ day(row.trip.deliveredOn) }}<br><small>{{ row.to }}</small></td>
                <td>{{ day(row.date) }}<br><small>{{ row.from }}</small></td>
                <td>{{ row.trip.vehicleNo }}</td>
                <td>{{ row.trip.driver }}<br><small>{{ row.trip.driverCode }}</small></td>
                <td>{{ row.type }}</td>
                <td>{{ money(row.advance) }}</td>
                <td>{{ money(row.amount) }}</td>
                <td><Badge v-if="row.trip.pod" tone="green">Received</Badge><PodButton v-else :trip-id="row.trip.id" /></td>
                <td><button v-if="row.trip.invoice" type="button" class="btn co-small ghost" @click="invoice = row">View</button><Badge v-else>After POD</Badge></td>
            </DataTable>

            <template v-else>
                <div class="op-filters">
                    <OpField v-for="[key, label] in filterKeys" :key="key" v-model="filters[key]" :label="label" :options="choices[key]" placeholder="All" @change="apply" />
                    <button type="button" class="btn co-small ghost" @click="clear">Clear</button>
                </div>
                <DataTable v-slot="{ row }" :headers="[...loadHeaders, 'Bid & Deliver']" :rows="list.data" :empty="tab === 'return' ? 'No return loads from your drop cities right now.' : 'No open loads right now.'">
                    <LoadCells :load="row" />
                    <td>
                        <small>{{ row.maker }}</small><br>
                        <Link class="btn co-small" :href="`/app/loads/${row.id}`">Start Bidding</Link>
                        <button type="button" class="btn co-small ghost" @click="send(`/app/loads/${row.id}/dismiss`)">Reject</button>
                    </td>
                </DataTable>
            </template>
            <Pager :list="list" />
        </Card>
        <InvoiceModal v-if="invoice" :load="invoice" @close="invoice = null" />
    </WorkspaceLayout>
</template>
