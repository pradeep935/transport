<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../../Layouts/WorkspaceLayout.vue';
import Card from '../../../Components/ui/Card.vue';
import Badge from '../../../Components/ui/Badge.vue';
import DataTable from '../../../Components/ui/DataTable.vue';
import OpField from '../../../Components/ui/OpField.vue';

const props = defineProps({ representatives: Array, roles: Array, employeeTypes: Array, modules: Array, canEdit: Boolean });

const blank = () => ({ name: '', designation: '', employee_type_id: '', employee_code: '', department: '', joining_date: '', is_signatory: 0, role_id: '', mobile: '', email: '', mobile_otp: '', email_otp: '' });
const adding = ref(false);
const form = useForm(blank());
const sendOtp = () => form.post('/app/company/representatives/otp', { preserveScroll: true, preserveState: true });
const add = () => form.post('/app/company/representatives', { preserveScroll: true, onSuccess: () => { adding.value = false; form.defaults(blank()).reset(); } });

const editing = ref(null);
const edit = useForm({ role_id: '', permissions: [] });
function openEdit(rep) {
    editing.value = rep;
    edit.role_id = rep.roleId;
    edit.permissions = rep.custom ? [...rep.permissions] : [];
}
const save = () => edit.post(`/app/company/representatives/${editing.value.id}`, { preserveScroll: true, onSuccess: () => (editing.value = null) });
const toggle = (rep) => confirm(rep.active ? `Deactivate access for ${rep.name}?` : `Reactivate ${rep.name}?`) && router.post(`/app/company/representatives/${rep.id}/toggle`, {}, { preserveScroll: true });

const history = ref(null);
const moduleName = (code) => props.modules.find((m) => m.code === code)?.name ?? code;
const errorList = computed(() => Object.values(form.errors));
</script>

<template>
    <WorkspaceLayout title="Representatives">
        <Card title="Representatives">
            <template #head><button v-if="canEdit && !adding" type="button" class="btn co-small" @click="adding = true">Add Representative</button></template>
            <DataTable v-slot="{ row }" :headers="['Representative', 'Contact', 'Role', 'Status', 'Action']" :rows="representatives">
                <td><strong data-no-translate>{{ row.name }}</strong><br><small data-no-translate>{{ row.designation }}</small></td>
                <td><span data-no-translate>{{ row.mobile }}<br>{{ row.email }}</span></td>
                <td>{{ row.role }}<template v-if="row.custom"> (custom)</template></td>
                <td><Badge :tone="row.active ? 'green' : 'red'">{{ row.active ? 'Active' : 'Deactivated' }}</Badge> <Badge v-if="row.primary">Primary</Badge></td>
                <td>
                    <span class="co-row-actions">
                        <template v-if="canEdit && !row.primary">
                            <button type="button" class="btn co-small ghost" @click="openEdit(row)">Permissions</button>
                            <button type="button" class="btn co-small ghost" @click="toggle(row)">{{ row.active ? 'Deactivate' : 'Reactivate' }}</button>
                        </template>
                        <button type="button" class="btn co-small ghost" @click="history = row">Activity</button>
                    </span>
                </td>
            </DataTable>
        </Card>

        <Card v-if="editing" :title="`Permissions for ${editing.name}`">
            <form class="op-form" @submit.prevent="save">
                <label class="op-field"><span>Role</span><select v-model="edit.role_id" class="op-input"><option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option></select></label>
                <p class="subtle">Leave all unticked to use what the role normally allows. Ticked screens replace it.</p>
                <div class="co-perm-grid"><label v-for="m in modules" :key="m.code" class="wt-check"><input v-model="edit.permissions" type="checkbox" :value="m.code"><span>{{ m.name }}</span></label></div>
                <p class="subtle">Now allowed: {{ editing.permissions.map(moduleName).join(', ') || 'nothing' }}</p>
                <button class="btn co-small" :disabled="edit.processing">Save Permissions</button>
                <button type="button" class="btn co-small ghost" @click="editing = null">Cancel</button>
            </form>
        </Card>

        <Card v-if="adding" title="Add Representative">
            <form class="op-form" @submit.prevent="add">
                <div class="op-grid">
                    <OpField v-model="form.name" label="Representative Full Name" required />
                    <OpField v-model="form.designation" label="Designation" required />
                    <label class="op-field"><span>Employee Type</span><select v-model="form.employee_type_id" class="op-input" required><option value="" disabled>Select</option><option v-for="t in employeeTypes" :key="t.id" :value="t.id">{{ t.name }}</option></select></label>
                    <OpField v-model="form.employee_code" label="Employee Code" />
                    <OpField v-model="form.department" label="Department" />
                    <OpField v-model="form.joining_date" label="Joining Date" type="date" />
                    <label class="op-field"><span>Authorized Signatory</span><select v-model="form.is_signatory" class="op-input"><option :value="1">Yes</option><option :value="0">No</option></select></label>
                    <label class="op-field"><span>Role</span><select v-model="form.role_id" class="op-input" required><option value="" disabled>Select</option><option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option></select></label>
                    <OpField v-model="form.mobile" label="Mobile Number" maxlength="10" required />
                    <OpField v-model="form.email" label="Email ID" type="email" required />
                    <OpField v-model="form.mobile_otp" label="Mobile OTP" maxlength="6" required />
                    <OpField v-model="form.email_otp" label="Email OTP" maxlength="6" required />
                </div>
                <p v-if="errorList.length" class="form-alert" role="alert">{{ errorList.join(' ') }}</p>
                <button type="button" class="btn co-small ghost" :disabled="form.processing" @click="sendOtp">Send OTP</button>
                <button class="btn co-small" :disabled="form.processing">Verify &amp; Add</button>
                <button type="button" class="btn co-small ghost" @click="adding = false">Cancel</button>
            </form>
        </Card>

        <Card v-if="history" :title="`Activity history · ${history.name}`">
            <template #head><button type="button" class="btn co-small ghost" @click="history = null">Close</button></template>
            <DataTable v-slot="{ row }" :headers="['Time', 'What happened']" :rows="history.activity" empty="No activity yet."><td>{{ row.at }}</td><td>{{ row.action }}</td></DataTable>
        </Card>
    </WorkspaceLayout>
</template>
