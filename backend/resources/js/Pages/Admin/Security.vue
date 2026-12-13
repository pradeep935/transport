<script setup>
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Badge from '../../Components/ui/Badge.vue';
import OpField from '../../Components/ui/OpField.vue';

defineProps({ enabled: Boolean, secret: String, link: String });
const confirmForm = useForm({ code: '' });
const off = useForm({ password: '' });
</script>

<template>
    <AdminLayout title="Security">
        <Card title="Two-factor login">
            <template #head><Badge :tone="enabled ? 'green' : 'yellow'">{{ enabled ? 'On' : 'Off' }}</Badge></template>
            <form v-if="enabled" class="op-form" @submit.prevent="off.post('/admin/security/disable', { onFinish: () => off.reset() })">
                <p>A code from your authenticator app is asked at every login.</p>
                <OpField v-model="off.password" label="Your password" type="password" autocomplete="current-password" :error="off.errors.password" required />
                <button class="btn co-small ghost">Turn off</button>
            </form>
            <template v-else-if="secret">
                <p>In your authenticator app, add an account with this key, then enter the code it shows.</p>
                <p><strong data-no-translate>{{ secret.match(/.{1,4}/g).join(' ') }}</strong></p>
                <p><a :href="link">Open in an authenticator app on this device</a></p>
                <form class="op-form" @submit.prevent="confirmForm.post('/admin/security/confirm')">
                    <OpField v-model="confirmForm.code" label="Code" inputmode="numeric" maxlength="6" :error="confirmForm.errors.code" required />
                    <button class="btn co-small">Confirm</button>
                </form>
            </template>
            <template v-else>
                <p>Protect your login with a code from an authenticator app.</p>
                <button type="button" class="btn co-small" @click="router.post('/admin/security/start')">Set up</button>
            </template>
        </Card>
    </AdminLayout>
</template>
