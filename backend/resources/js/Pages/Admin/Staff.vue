<script setup>
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import OpField from '../../Components/ui/OpField.vue';

defineProps({ staff: Array, roles: Array });
const form = useForm({ name: '', email: '', role_id: '', password: '' });
const add = () => form.post('/admin/staff', { preserveScroll: true, onSuccess: () => form.reset() });
const toggle = (row) => confirm(`${row.active ? 'Disable' : 'Enable'} ${row.name}?`) && router.post(`/admin/staff/${row.id}/toggle`, {}, { preserveScroll: true });
const reset = (row) => confirm(`Remove two-factor login for ${row.name}?`) && router.post(`/admin/staff/${row.id}/reset-two-factor`, {}, { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Staff">
        <Card title="Staff accounts">
            <DataTable v-slot="{ row }" :headers="['Name', 'Email', 'Role', 'Two-factor', 'Status', 'Action']" :rows="staff">
                <td>{{ row.name }}</td><td>{{ row.email }}</td><td>{{ row.role }}</td><td>{{ row.twoFactor ? 'On' : 'Off' }}</td>
                <td><Badge :tone="row.active ? 'green' : 'red'">{{ row.active ? 'Active' : 'Disabled' }}</Badge></td>
                <td>
                    <span v-if="!row.self" class="co-row-actions">
                        <button type="button" class="btn co-small ghost" @click="toggle(row)">{{ row.active ? 'Disable' : 'Enable' }}</button>
                        <button v-if="row.twoFactor" type="button" class="btn co-small ghost" @click="reset(row)">Reset two-factor</button>
                    </span>
                    <span v-else>You</span>
                </td>
            </DataTable>
        </Card>
        <Card title="Add staff member">
            <form class="op-form" @submit.prevent="add">
                <div class="op-grid">
                    <OpField v-model="form.name" label="Name" :error="form.errors.name" required />
                    <OpField v-model="form.email" label="Email" type="email" :error="form.errors.email" required />
                    <OpField v-model="form.role_id" label="Role" :options="roles" :error="form.errors.role_id" required />
                    <OpField v-model="form.password" label="First password (12+ letters and numbers)" type="password" autocomplete="new-password" :error="form.errors.password" required />
                </div>
                <button class="btn co-small" :disabled="form.processing">Add</button>
            </form>
        </Card>
    </AdminLayout>
</template>
