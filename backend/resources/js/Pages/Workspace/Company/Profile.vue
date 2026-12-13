<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../../Layouts/WorkspaceLayout.vue';
import Card from '../../../Components/ui/Card.vue';
import Kpi from '../../../Components/ui/Kpi.vue';
import Specs from '../../../Components/ui/Specs.vue';
import Badge from '../../../Components/ui/Badge.vue';
import OpField from '../../../Components/ui/OpField.vue';
import Icon from '../../../Components/ui/Icon.vue';

const props = defineProps({ company: Object, kyc: Array, counts: Object, canEdit: Boolean });
const editing = ref(false);
const form = useForm({ contact_mobile: props.company.contact, website: props.company.website ?? '', fleet_size: props.company.fleet ?? '', location_count: props.company.locations ?? '' });
const save = () => form.post('/app/company/profile', { preserveScroll: true, onSuccess: () => (editing.value = false) });
const verified = () => props.kyc.every((k) => k.verified);
</script>

<template>
    <WorkspaceLayout title="Company Profile">
        <div class="db-kpis">
            <Kpi label="KYC Status" :value="verified() ? 'Verified' : 'In Review'" icon="shield" :tone="verified() ? 'green' : 'yellow'" />
            <Kpi label="Representatives" :value="counts.representatives" icon="driver" />
            <Kpi label="Vehicles approved" :value="counts.vehicles" icon="truck" />
            <Kpi label="Drivers" :value="counts.drivers" icon="handshake" />
            <Kpi label="Pending Driver Requests" :value="counts.requests" icon="handshake" :tone="counts.requests ? 'yellow' : ''" />
        </div>
        <div class="db-grid">
            <Card title="Company Profile">
                <template #head><button v-if="canEdit && !editing" type="button" class="btn co-small ghost" @click="editing = true">Edit contact details</button></template>
                <form v-if="editing" class="op-form" @submit.prevent="save">
                    <div class="op-grid">
                        <OpField v-model="form.contact_mobile" label="Contact Number" maxlength="10" required />
                        <OpField v-model="form.website" label="Website" />
                        <OpField v-model="form.fleet_size" label="Number of Vehicles / Fleet" type="number" />
                        <OpField v-model="form.location_count" label="Number of Locations / Plants" type="number" />
                    </div>
                    <p class="subtle">Legal name, company type, addresses and KYC details can only be changed through a Wheeltrack review.</p>
                    <button class="btn co-small" :disabled="form.processing">Save Changes</button>
                    <button type="button" class="btn co-small ghost" @click="editing = false">Cancel</button>
                </form>
                <Specs v-else :rows="[['Legal Company Name', company.legalName], ['Trade / Brand Name', company.tradeName ?? '—'], ['Company Type', company.type], ['Nature of Business', company.nature ?? '—'], ['Industry', company.industry], ['Year of Establishment', company.year ?? '—'], ['Contact Number', company.contact], ['Business Email', company.email], ['Website', company.website ?? '—'], ['Fleet Size', company.fleet ?? '—'], ['Locations / Plants', company.locations ?? '—'], ...company.addresses.map((a) => [a.label, a.text])]" />
            </Card>
            <Card title="KYC Status">
                <ul class="db-docs">
                    <li v-for="k in kyc" :key="k.name">
                        <span class="db-doc-icon"><Icon name="idCard" /></span>
                        <span class="db-doc-name"><strong>{{ k.name }}</strong><small data-no-translate>{{ k.number }}</small></span>
                        <Badge :tone="k.verified ? 'green' : 'yellow'">{{ k.status }}</Badge>
                    </li>
                </ul>
                <p v-if="!kyc.length" class="co-empty">No business numbers on record.</p>
            </Card>
        </div>
    </WorkspaceLayout>
</template>
