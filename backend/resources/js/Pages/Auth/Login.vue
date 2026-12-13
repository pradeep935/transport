<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Field from '../../Components/Field.vue';
import OtpField from '../../Components/OtpField.vue';

const props = defineProps({ otpMobile: String });
const method = ref(props.otpMobile ? 'otp' : 'password');

const password = useForm({ identifier: '', password: '', remember: false });
const request = useForm({ mobile: '' });
const code = useForm({ code: '' });
</script>

<template>
    <Head title="Login" />
    <AuthLayout>
        <h1>Login</h1>
        <p class="subtle">Welcome back! Please login to your account.</p>
        <div class="auth-tabs" role="tablist">
            <button type="button" role="tab" class="auth-tab" :class="{ active: method === 'otp' }" :aria-selected="method === 'otp'" @click="method = 'otp'">Login with OTP</button>
            <button type="button" role="tab" class="auth-tab" :class="{ active: method === 'password' }" :aria-selected="method === 'password'" @click="method = 'password'">Login with Password</button>
        </div>

        <form v-if="method === 'password'" @submit.prevent="password.post('/login', { onError: () => password.reset('password') })">
            <Field v-model="password.identifier" label="Email or Mobile Number" type="text" autocomplete="username" autocapitalize="none" :error="password.errors.identifier" required />
            <Field v-model="password.password" label="Password" type="password" autocomplete="current-password" :error="password.errors.password" required />
            <label class="wt-check"><input v-model="password.remember" type="checkbox"><span>Keep me logged in</span></label>
            <button class="btn full auth-submit" :disabled="password.processing">Login</button>
        </form>

        <form v-else-if="!otpMobile" @submit.prevent="request.post('/login/otp')">
            <Field v-model="request.mobile" label="Mobile Number" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" :error="request.errors.mobile || request.errors.otp" required />
            <button class="btn full auth-submit" :disabled="request.processing">Send OTP</button>
        </form>

        <form v-else @submit.prevent="code.post('/login/otp/verify')">
            <OtpField v-model="code.code" :label="`OTP sent to ${otpMobile}`" :error="code.errors.code" />
            <button class="btn full auth-submit" :disabled="code.processing">Verify &amp; Login</button>
            <button type="button" class="wt-link" @click="router.post('/login/otp', { mobile: otpMobile })">Resend OTP</button>
            <p v-if="$page.props.errors.otp" class="field-error" role="alert">{{ $page.props.errors.otp }}</p>
            <button type="button" class="wt-link" @click="router.post('/login/otp/change')">Change number</button>
        </form>

        <p class="auth-forgot-row"><Link class="auth-forgot" href="/forgot">Forgot User ID / Password?</Link></p>
        <p class="auth-register">Don't have an account? <Link href="/register">Register</Link></p>
    </AuthLayout>
</template>
