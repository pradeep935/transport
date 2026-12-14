<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import OpField from '../../Components/ui/OpField.vue';
import { money } from '../../lib/format';

const props = defineProps({ load: Object, bids: Array, trip: Array, canCancel: Boolean });
const form = useForm({ reason: '' });
const cancel = () => confirm(`Cancel load ${props.load.code}? Its pending bids will be closed.`) && form.post(`/admin/loads/${props.load.id}/cancel`, { preserveScroll: true });
</script>

<template>
    <AdminLayout :title="`Load ${load.code}`">
        <p><Link href="/admin/loads">← Loads</Link> · <Link :href="`/admin/accounts/${load.poster.id}`" data-no-translate>{{ load.poster.name }}</Link> <Badge>{{ load.status }}</Badge></p>
        <Card title="Load details">
            <dl class="wt-facts ad-facts-grid"><div v-for="[name, value] in load.facts" :key="name"><dt>{{ name }}</dt><dd data-no-translate>{{ value }}</dd></div></dl>
        </Card>
        <Card v-if="trip" title="Trip">
            <dl class="wt-facts ad-facts-grid"><div v-for="[name, value] in trip" :key="name"><dt>{{ name }}</dt><dd data-no-translate>{{ value }}</dd></div></dl>
        </Card>
        <Card title="Bids">
            <DataTable v-slot="{ row }" :headers="['Bidder', 'Amount', 'Status']" :rows="bids" empty="No bids yet.">
                <td><Link :href="`/admin/accounts/${row.partyId}`" data-no-translate>{{ row.by }}</Link></td>
                <td data-no-translate>{{ money(row.amount) }}</td>
                <td>{{ row.status }}</td>
            </DataTable>
        </Card>
        <Card v-if="canCancel" title="Cancel this load">
            <form class="op-form wt-narrow" @submit.prevent="cancel">
                <OpField v-model="form.reason" label="Reason" maxlength="500" :error="form.errors.reason" required />
                <button class="btn co-small ghost" :disabled="form.processing">Cancel load</button>
            </form>
        </Card>
    </AdminLayout>
</template>
