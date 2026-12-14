<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import Details from '../../Components/admin/Details.vue';
import Documents from '../../Components/admin/Documents.vue';
import KycChecks from '../../Components/admin/KycChecks.vue';

const props = defineProps({ driver: Object, block: Object, documents: Array, checks: Array, decisions: Array });
const form = useForm({ decision: '', remarks: '' });
const buttons = { approve: ['Activate Driver', ''], reject: ['Reject', 'ghost'], suspend: ['Deactivate Driver', 'ghost'], restore: ['Activate Again', ''] };
const tone = computed(() => ({ Approved: 'green', Rejected: 'red', Suspended: 'red' })[props.driver.status] ?? 'yellow');

function decide(decision) {
    if (['reject', 'suspend'].includes(decision) && !window.confirm(`${buttons[decision][0]}: ${props.driver.name}?`)) return;
    form.decision = decision;
    form.post(`/admin/drivers/${props.driver.id}`, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <AdminLayout :title="driver.name">
        <p>
            <Link href="/admin/drivers">← Drivers</Link> · <span data-no-translate>{{ driver.code }} · {{ driver.mobile }}</span> · {{ driver.company || 'Not linked to a transporter' }}
            <Badge :tone="tone">{{ driver.status }}</Badge>
        </p>

        <Details :block="block" />

        <Card title="KYC checks">
            <KycChecks :checks="checks" />
        </Card>

        <Card title="Documents">
            <Documents :documents="documents" />
        </Card>

        <Card v-if="decisions.length" title="Decision">
            <div class="pd-field">
                <label for="remarks">Reviewer remarks</label>
                <textarea id="remarks" v-model="form.remarks" rows="3" maxlength="1000" placeholder="Required for rejection and deactivation."></textarea>
            </div>
            <p v-if="form.errors.decision || form.errors.remarks" class="op-error" role="alert">{{ form.errors.decision || form.errors.remarks }}</p>
            <p><small>Until the driver is activated a transporter cannot put them on a trip.</small></p>
            <div class="wt-actions">
                <button v-for="key in decisions" :key="key" type="button" class="btn co-small" :class="buttons[key][1]" :disabled="form.processing" @click="decide(key)">{{ buttons[key][0] }}</button>
            </div>
        </Card>
    </AdminLayout>
</template>
