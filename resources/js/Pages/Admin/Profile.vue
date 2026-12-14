<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import OpField from '../../Components/ui/OpField.vue';
import PasswordForm from '../../Components/PasswordForm.vue';

const props = defineProps({ profile: Object });
const form = useForm({ name: props.profile.name, email: props.profile.email, current_password: '' });
const emailChanged = computed(() => form.email.toLowerCase() !== props.profile.email);
const save = () => form.post('/admin/profile', { preserveScroll: true, onSuccess: () => form.reset('current_password') });
</script>

<template>
    <AdminLayout title="My Profile">
        <Card title="Profile">
            <form class="op-form wt-narrow" @submit.prevent="save">
                <OpField v-model="form.name" label="Name" autocomplete="name" :error="form.errors.name" required />
                <OpField v-model="form.email" label="Email" type="email" autocomplete="username" :error="form.errors.email" required />
                <OpField v-if="emailChanged" v-model="form.current_password" label="Current password" type="password" autocomplete="current-password" :error="form.errors.current_password" required />
                <button class="btn co-small" :disabled="form.processing">Save</button>
            </form>
        </Card>
        <PasswordForm url="/admin/profile/password" hint="New password (12+ letters and numbers)" />
    </AdminLayout>
</template>
