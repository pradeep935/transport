<script setup>
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Field from '../../Components/Field.vue';
import OtpField from '../../Components/OtpField.vue';

const props = defineProps({ types: Array, languages: Array, pending: Object, policies: Array, chosen: Number });

const step = computed(() => {
    if (!props.pending) return 'contact';
    return props.pending.mobileVerified && props.pending.emailVerified ? 'password' : 'verify';
});

const chosenName = computed(() => props.types.find((type) => type.id === props.chosen)?.name);

const contact = useForm({ signup_type_id: props.chosen ?? 1, language_id: 1, mobile: '', email: '' });
const codes = { mobile: useForm({ channel: 'mobile', code: '' }), email: useForm({ channel: 'email', code: '' }) };
const finish = useForm({ password: '', password_confirmation: '', terms: false, privacy: false });

function verify(channel) {
    codes[channel].post('/register/verify', { preserveScroll: true });
}
</script>

<template>
    <Head title="Register" />
    <AuthLayout :back="chosenName ? '/join' : '/'">
        <h1>Create Account</h1>

        <form v-if="step === 'contact'" @submit.prevent="contact.post('/register')">
            <!-- The type picked on the Join page is sent with the form; only a direct visit has to choose it here. -->
            <p v-if="chosenName" class="auth-chosen"><span>I am registering as</span> <strong>{{ chosenName }}</strong></p>
            <Field v-else label="I am registering as" :error="contact.errors.signup_type_id">
                <template #default="{ id }">
                    <select :id="id" v-model="contact.signup_type_id">
                        <option v-for="type in types" :key="type.id" :value="type.id">{{ type.name }}</option>
                    </select>
                </template>
            </Field>
            <fieldset class="auth-radios">
                <legend>Preferred language</legend>
                <label v-for="language in languages" :key="language.id">
                    <input v-model="contact.language_id" type="radio" name="language_id" :value="language.id">
                    <span data-no-translate>{{ language.name }}</span>
                </label>
                <p v-if="contact.errors.language_id" class="field-error" role="alert">{{ contact.errors.language_id }}</p>
            </fieldset>
            <Field v-model="contact.mobile" label="Mobile Number" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel-national" placeholder="98XXXXXXXX" :error="contact.errors.mobile" required />
            <Field v-model="contact.email" label="Email ID" type="email" autocomplete="email" placeholder="you@example.com" :error="contact.errors.email" required />
            <p v-if="contact.errors.otp" class="field-error" role="alert">{{ contact.errors.otp }}</p>
            <button class="btn full auth-submit" :disabled="contact.processing">Send OTP</button>
        </form>

        <template v-else-if="step === 'verify'">
            <template v-for="channel in ['mobile', 'email']" :key="channel">
                <p v-if="pending[`${channel}Verified`]" class="wt-status">✓ {{ pending[channel] }} verified</p>
                <form v-else @submit.prevent="verify(channel)">
                    <OtpField v-model="codes[channel].code" :label="`OTP sent to ${pending[channel]}`" :error="codes[channel].errors[`code_${channel}`] || codes[channel].errors.code" />
                    <button class="btn full auth-submit" :disabled="codes[channel].processing">Verify {{ channel === 'mobile' ? 'Mobile' : 'Email' }}</button>
                    <button type="button" class="wt-link" @click="router.post('/register/resend', { channel }, { preserveScroll: true })">Resend OTP</button>
                </form>
            </template>
            <p v-if="$page.props.errors.otp" class="field-error" role="alert">{{ $page.props.errors.otp }}</p>
            <button type="button" class="wt-link" @click="router.post('/register/restart')">Change mobile or email</button>
        </template>

        <form v-else @submit.prevent="finish.post('/register/complete', { onError: () => finish.reset('password', 'password_confirmation') })">
            <Field v-model="finish.password" label="Set Password" type="password" autocomplete="new-password" :error="finish.errors.password" required />
            <Field v-model="finish.password_confirmation" label="Re-enter Password" type="password" autocomplete="new-password" required />
            <div v-for="policy in policies" :key="policy.name">
                <p><strong>{{ policy.name }}</strong></p>
                <div class="wt-policy" tabindex="0">
                    <template v-for="(text, heading) in policy.sections" :key="heading">
                        <h3>{{ heading }}</h3>
                        <p>{{ text }}</p>
                    </template>
                </div>
            </div>
            <label class="wt-check"><input v-model="finish.terms" type="checkbox"><span>I agree to the Terms &amp; Conditions</span></label>
            <label class="wt-check"><input v-model="finish.privacy" type="checkbox"><span>I agree to the Privacy Policy</span></label>
            <p v-if="finish.errors.terms || finish.errors.privacy" class="field-error" role="alert">Terms and Privacy Policy are required.</p>
            <button class="btn full auth-submit" :disabled="finish.processing">Create Account</button>
        </form>

        <p class="auth-register">Already have an account? <Link href="/login">Login</Link></p>
    </AuthLayout>
</template>
