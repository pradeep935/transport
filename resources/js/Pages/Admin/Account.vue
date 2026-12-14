<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Badge from '../../Components/ui/Badge.vue';
import Details from '../../Components/admin/Details.vue';
import Documents from '../../Components/admin/Documents.vue';
import KycChecks from '../../Components/admin/KycChecks.vue';

const props = defineProps({ party: Object, blocks: Array, documents: Array, checks: Array, history: Array, decisions: Array });
const form = useForm({ decision: '', remarks: '' });
const buttons = { approve: ['Activate Account', ''], info: ['Request More Information', 'ghost'], reject: ['Reject', 'ghost'], suspend: ['Deactivate Account', 'ghost'], restore: ['Activate Again', ''] };
const tone = computed(() => ({ Approved: 'green', Rejected: 'red', Suspended: 'red' })[props.party.status] ?? 'yellow');

function decide(decision) {
    if (['reject', 'suspend'].includes(decision) && !window.confirm(`${buttons[decision][0]}: ${props.party.name}?`)) return;
    form.decision = decision;
    form.post(`/admin/accounts/${props.party.id}`, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <AdminLayout :title="party.name">
        <p><Link href="/admin/accounts">← Registrations</Link> · {{ party.code }} · {{ party.type }} <Badge :tone="tone">{{ party.status }}</Badge></p>

        <Details v-for="block in blocks" :key="block.title" :block="block" />

        <Card title="KYC checks">
            <KycChecks :checks="checks" />
        </Card>

        <Card title="Documents">
            <Documents :documents="documents" />
        </Card>

        <Card v-if="decisions.length" title="Decision">
            <div class="pd-field">
                <label for="remarks">Reviewer remarks</label>
                <textarea id="remarks" v-model="form.remarks" rows="3" maxlength="1000" placeholder="Required for rejection, information requests and suspension. The applicant sees this."></textarea>
            </div>
            <p v-if="form.errors.decision || form.errors.remarks" class="op-error" role="alert">{{ form.errors.decision || form.errors.remarks }}</p>
            <p><small>Until the account is activated it cannot post loads, bid or run trips.</small></p>
            <div class="wt-actions">
                <button v-for="key in decisions" :key="key" type="button" class="btn co-small" :class="buttons[key][1]" :disabled="form.processing" @click="decide(key)">{{ buttons[key][0] }}</button>
            </div>
        </Card>

        <Card title="History">
            <DataTable v-slot="{ row }" :headers="['When', 'Submission', 'Status', 'By', 'Remarks']" :rows="history" empty="No history recorded.">
                <td>{{ row.at }}</td>
                <td>v{{ row.version }}</td>
                <td>{{ row.status }}</td>
                <td>{{ row.by || '—' }}</td>
                <td>{{ row.remarks || '—' }}</td>
            </DataTable>
        </Card>
    </AdminLayout>
</template>
