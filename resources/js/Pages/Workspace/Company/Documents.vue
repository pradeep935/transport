<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../../Layouts/WorkspaceLayout.vue';
import Card from '../../../Components/ui/Card.vue';
import Kpi from '../../../Components/ui/Kpi.vue';
import Badge from '../../../Components/ui/Badge.vue';
import DataTable from '../../../Components/ui/DataTable.vue';
import OpField from '../../../Components/ui/OpField.vue';
import { day } from '../../../lib/format';

const props = defineProps({ documents: Array, renewals: Array, companyTypes: Array, vehicleTypes: Array, vehicles: Array, missing: Array });
const tone = { valid: 'green', expiring: 'yellow', expired: 'red' };
const label = { valid: 'Valid', expiring: 'Expiring Soon', expired: 'Expired' };
const counts = computed(() => [
    ['Missing documents', props.missing.length, 'red'],
    ['Pending verification', props.documents.filter((d) => [1, 2, 3].includes(d.statusId)).length, 'yellow'],
    ['Rejected documents', props.documents.filter((d) => d.statusId === 5).length, 'red'],
    ['Expiring documents', props.documents.filter((d) => d.expiry === 'expiring').length, 'yellow'],
    ['Expired documents', props.documents.filter((d) => d.expiry === 'expired').length, 'red'],
]);
const dated = computed(() => props.documents.filter((d) => d.validUpto));

const form = useForm({ vehicle_id: '', type_id: '', valid_upto: '', file: null });
const types = computed(() => (form.vehicle_id ? props.vehicleTypes : props.companyTypes));
const input = ref(null);
const upload = () => form.post('/app/company/documents', { preserveScroll: true, onSuccess: () => { form.reset(); input.value.value = ''; } });
const errorList = computed(() => Object.values(form.errors));
</script>

<template>
    <WorkspaceLayout title="Documents & Compliance">
        <div class="db-kpis"><Kpi v-for="[name, n, colour] in counts" :key="name" :label="name" :value="n" icon="idCard" :tone="n ? colour : 'green'" /></div>
        <p v-if="missing.length" class="notice warning">Still needed: {{ missing.join(', ') }}</p>

        <Card title="Upload or renew a document">
            <form class="op-form" @submit.prevent="upload">
                <div class="op-grid">
                    <label class="op-field"><span>For</span><select v-model="form.vehicle_id" class="op-input" @change="form.type_id = ''"><option value="">Company</option><option v-for="v in vehicles" :key="v.id" :value="v.id">{{ v.no }}</option></select></label>
                    <label class="op-field"><span>Document</span><select v-model="form.type_id" class="op-input" required><option value="" disabled>Select</option><option v-for="t in types" :key="t.id" :value="t.id">{{ t.name }}</option></select></label>
                    <OpField v-model="form.valid_upto" label="Valid Until (if it expires)" type="date" />
                    <label class="op-field"><span>File (JPG, PNG or PDF, up to 5 MB)</span><input ref="input" type="file" accept=".jpg,.jpeg,.png,.pdf" required @change="form.file = $event.target.files[0]"></label>
                </div>
                <p v-if="errorList.length" class="form-alert" role="alert">{{ errorList.join(' ') }}</p>
                <button class="btn co-small" :disabled="form.processing">Upload</button>
            </form>
        </Card>

        <Card title="All Documents">
            <DataTable v-slot="{ row }" :headers="['Owner', 'Document', 'File', 'Status']" :rows="documents" empty="No documents.">
                <td data-no-translate>{{ row.owner }}</td><td>{{ row.name }}</td>
                <td><a :href="`/app/documents/${row.id}`" data-no-translate>{{ row.file }}</a> <small>v{{ row.version }}</small></td>
                <td><Badge :tone="row.statusId === 4 ? 'green' : row.statusId === 5 ? 'red' : 'yellow'">{{ row.status }}</Badge><small v-if="row.reason"> {{ row.reason }}</small></td>
            </DataTable>
        </Card>
        <Card title="Expiry Tracking">
            <DataTable v-slot="{ row }" :headers="['Owner', 'Document', 'Valid Until', 'Status']" :rows="dated" empty="No documents with validity dates yet.">
                <td data-no-translate>{{ row.owner }}</td><td>{{ row.name }}</td><td>{{ day(row.validUpto) }}</td><td><Badge :tone="tone[row.expiry]">{{ label[row.expiry] }}</Badge></td>
            </DataTable>
        </Card>
        <Card title="Renewal History">
            <DataTable v-slot="{ row }" :headers="['Owner', 'Document', 'Previous Version', 'Uploaded']" :rows="renewals" empty="No renewals yet.">
                <td data-no-translate>{{ row.owner }}</td><td>{{ row.name }}</td><td>v{{ row.version }}</td><td>{{ row.uploaded }}</td>
            </DataTable>
        </Card>
    </WorkspaceLayout>
</template>
