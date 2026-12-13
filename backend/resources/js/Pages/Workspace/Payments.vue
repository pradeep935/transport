<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import PeriodPicker from '../../Components/workspace/PeriodPicker.vue';
import InvoiceModal from '../../Components/workspace/InvoiceModal.vue';
import { day, money } from '../../lib/format';
import { send } from '../../lib/actions';

const props = defineProps({ tab: String, counts: Object, list: Object, period: Object, search: String });
const ws = computed(() => usePage().props.ws);
const maker = computed(() => ws.value.role === 'manufacturer');
const items = computed(() => Object.entries(props.counts).map(([state, count]) => [state, state, count]));
const active = ref(props.tab);
const period = reactive({ ...props.period });
const typed = ref(props.search);
const invoice = ref(null);

// Choosing a period or searching starts again from the first page.
function apply(invoiceNumber = props.search) {
    const custom = period.name === 'Custom' ? { from: period.from, to: period.to } : {};
    router.get('/app/payments', { tab: props.tab, period: period.name, invoice: invoiceNumber, ...custom }, { preserveState: true, preserveScroll: true, replace: true });
}
watch(() => [period.name, period.name === 'Custom' && period.from, period.name === 'Custom' && period.to], () => apply());

function record(load) {
    if (window.confirm(`Record ${money(load.trip.outstanding)} as paid for ${load.trip.invoice}? This only records the payment; no money moves.`)) {
        send(`/app/trips/${load.trip.id}/pay`);
    }
}
</script>

<template>
    <WorkspaceLayout title="Payment & Invoice">
        <Tabs v-model="active" base="/app/payments" :items="items" />
        <Card :title="`${tab} invoices`">
            <PeriodPicker v-model="period" />
            <form class="op-row" @submit.prevent="apply(typed)">
                <input v-model="typed" class="op-input" placeholder="Invoice no." aria-label="Invoice number">
                <button class="btn co-small">Find</button>
            </form>
            <DataTable v-slot="{ row }" :headers="['Load ID', maker ? 'Transporter' : 'Manufacturer', 'Invoice date', 'Total amount', 'Outstanding', 'Invoice no.', 'Action']" :rows="list.data" :empty="`No ${tab.toLowerCase()} invoices in this period.`">
                <td>{{ row.code }}</td>
                <td>{{ maker ? row.trip.carrier : row.maker }}</td>
                <td>{{ day(row.trip.deliveredOn) }}</td>
                <td>{{ money(row.amount) }}</td>
                <td>{{ money(row.trip.outstanding) }}</td>
                <td>{{ row.trip.invoice }}</td>
                <td>
                    <button type="button" class="btn co-small ghost" @click="invoice = row">View / Download</button>
                    <button v-if="row.trip.outstanding" type="button" class="btn co-small" @click="record(row)">{{ maker ? 'Record payment' : 'Mark paid' }}</button>
                </td>
            </DataTable>
            <Pager :list="list" />
        </Card>
        <InvoiceModal v-if="invoice" :load="invoice" @close="invoice = null" />
    </WorkspaceLayout>
</template>
