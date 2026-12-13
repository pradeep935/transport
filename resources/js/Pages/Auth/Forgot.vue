<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Field from '../../Components/Field.vue';
import OtpField from '../../Components/OtpField.vue';

const props = defineProps({ pending: Object, found: Object });
const mode = ref(props.pending?.mode ?? 'password');

const request = useForm({ mode: mode.value, identifier: '' });
const reset = useForm({ code: '', password: '', password_confirmation: '' });
const userId = useForm({ code: '' });

function choose(value) {
    mode.value = value;
    request.clearErrors();
    if (props.pending) router.post('/forgot/restart', {}, { preserveState: true });
}

function send() {
    request.mode = mode.value;
    request.post('/forgot/send', { preserveState: true });
}
</script>

<template>
    <Head title="Forgot User ID / Password" />
    <AuthLayout>
        <h1>Forgot User ID / Password</h1>

        <template v-if="found">
            <p class="wt-status">Your User ID is your mobile number <strong>{{ found.mobile }}</strong> or your email <strong>{{ found.email }}</strong>.</p>
        </template>

        <template v-else>
            <div class="auth-tabs" role="tablist">
                <button type="button" role="tab" class="auth-tab" :class="{ active: mode === 'password' }" :aria-selected="mode === 'password'" @click="choose('password')">Forgot Password</button>
                <button type="button" role="tab" class="auth-tab" :class="{ active: mode === 'userid' }" :aria-selected="mode === 'userid'" @click="choose('userid')">Forgot User ID</button>
            </div>

            <form v-if="!pending" @submit.prevent="send">
                <Field v-model="request.identifier" :label="mode === 'userid' ? 'Email ID' : 'Email or Mobile Number'" :type="mode === 'userid' ? 'email' : 'text'" :error="request.errors.identifier || request.errors.otp" required />
                <button class="btn full auth-submit" :disabled="request.processing">Send OTP</button>
            </form>

            <form v-else-if="pending.mode === 'password'" @submit.prevent="reset.post('/forgot/password', { preserveState: true })">
                <OtpField v-model="reset.code" :label="`OTP sent to ${pending.identifier}`" :error="reset.errors.code" />
                <Field v-model="reset.password" label="New Password" type="password" autocomplete="new-password" :error="reset.errors.password" required />
                <Field v-model="reset.password_confirmation" label="Confirm Password" type="password" autocomplete="new-password" required />
                <button class="btn full auth-submit" :disabled="reset.processing">Reset Password</button>
                <button type="button" class="wt-link" @click="router.post('/forgot/restart')">Start again</button>
            </form>

            <form v-else @submit.prevent="userId.post('/forgot/user-id')">
                <OtpField v-model="userId.code" :label="`OTP sent to ${pending.identifier}`" :error="userId.errors.code" />
                <button class="btn full auth-submit" :disabled="userId.processing">Verify OTP</button>
                <button type="button" class="wt-link" @click="router.post('/forgot/restart')">Start again</button>
            </form>
        </template>

        <p class="auth-register"><Link href="/login">Back to Login</Link></p>
    </AuthLayout>
</template>
