<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import StatusBadge from '../../Components/workspace/StatusBadge.vue';
import InvoiceModal from '../../Components/workspace/InvoiceModal.vue';
import PodButton from '../../Components/workspace/PodButton.vue';
import { money } from '../../lib/format';

const props = defineProps({ tab: String, counts: Object, list: Object });
const maker = computed(() => usePage().props.ws.role === 'manufacturer');
const items = computed(() => [['active', 'Active Trips'], ['upcoming', 'Upcoming'], ['completed', 'Completed Trips'], ['cancelled', 'Cancelled']].map(([k, label]) => [k, label, props.counts[k]]));
const active = ref(props.tab);
const invoice = ref(null);
</script>

<template>
    <WorkspaceLayout title="Trip Management">
        <Tabs v-model="active" base="/app/trips" :items="items" />
        <Card :title="items.find((i) => i[0] === tab)[1]">
            <DataTable v-slot="{ row }" :headers="['Load ID', 'Vehicle no.', 'Driver', 'Contact', maker ? 'Transporter' : 'Manufacturer', 'Pick up point', 'Destination', 'Material', 'Amount', 'Action']" :rows="list.data" empty="No trips in this list.">
                <td>{{ row.code }}</td>
                <td>{{ row.trip?.vehicleNo ?? '—' }}</td>
                <td>{{ row.trip?.driver ?? '—' }}</td>
                <td>{{ row.trip?.driverPhone ?? '—' }}</td>
                <td>{{ maker ? row.trip?.carrier ?? '—' : row.maker }}</td>
                <td>{{ row.from }}</td>
                <td>{{ row.to }}</td>
                <td>{{ row.material }}</td>
                <td>{{ money(row.amount) }}</td>
                <td>
                    <Link v-if="tab === 'active'" class="btn co-small ghost" :href="`/app/track?q=${row.code}`">Track</Link>
                    <Link v-else-if="tab === 'upcoming' && !maker" class="btn co-small" :href="`/app/loads/${row.id}/assign`">Start Assignment</Link>
                    <template v-else-if="tab === 'completed'">
                        <button v-if="row.trip.pod" type="button" class="btn co-small ghost" @click="invoice = row">Invoice</button>
                        <Badge v-else-if="maker" tone="yellow">POD pending</Badge>
                        <PodButton v-else :trip-id="row.trip.id" />
                    </template>
                    <StatusBadge v-else :load="row" />
                </td>
            </DataTable>
            <Pager :list="list" />
        </Card>
        <InvoiceModal v-if="invoice" :load="invoice" @close="invoice = null" />
    </WorkspaceLayout>
</template>
