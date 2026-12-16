<script setup>
import { useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String, model: String });
const form = useForm({ model: props.model ?? '', dashboard: false });
const toDashboard = () => { form.dashboard = true; form.post(`/onboarding/${props.step}`); };
const choices = [['owner', 'Owner Driver', 'I own/manage a vehicle and drive.'], ['transporter', 'Transporter Driver', 'I drive for a transporter. I will enter my Transporter ID.']];
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" @submit.prevent="form.post(`/onboarding/${props.step}`)">
            <div class="op-cards" role="radiogroup" aria-label="Operating model">
                <label v-for="[value, title, text] in choices" :key="value" class="op-card" :class="{ selected: form.model === value }">
                    <input v-model="form.model" type="radio" name="model" :value="value">
                    <span class="op-radio" aria-hidden="true"></span>
                    <span class="op-art">
                        <template v-if="value === 'owner'"><svg viewBox="0 0 120 72" aria-hidden="true"><rect x="4" y="10" width="68" height="40" rx="4" fill="#111"/><path d="M76 22h22c2.5 0 4.6 1.2 6 3.2l10.4 14.6c.7 1 1.1 2.2 1.1 3.4V50a4 4 0 0 1-4 4H76Z" fill="#ef1017"/><path d="M84 28h12.5l7.5 10.5H84Z" fill="#fff"/><rect x="2" y="50" width="114" height="6" rx="3" fill="#111"/><circle cx="24" cy="58" r="9" fill="#111" stroke="#fff" stroke-width="3"/><circle cx="24" cy="58" r="3" fill="#fff"/><circle cx="52" cy="58" r="9" fill="#111" stroke="#fff" stroke-width="3"/><circle cx="52" cy="58" r="3" fill="#fff"/><circle cx="96" cy="58" r="9" fill="#111" stroke="#fff" stroke-width="3"/><circle cx="96" cy="58" r="3" fill="#fff"/><path d="M14 20h40M14 28h28" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".35"/></svg></template>
                        <template v-else><svg viewBox="0 0 96 96" aria-hidden="true"><path d="M26 30c0-4 2-8 6-9.5C36 18 42 16 48 16s12 2 16 4.5c4 1.5 6 5.5 6 9.5v3H26Z" fill="#111"/><rect x="24" y="32" width="48" height="6" rx="3" fill="#ef1017"/><circle cx="48" cy="24" r="4" fill="#fff"/><path d="M32 38c0 10 7 18 16 18s16-8 16-18Z" fill="#111"/><path d="M14 92V80c0-12 10-20 22-22l12 10 12-10c12 2 22 10 22 22v12Z" fill="#111"/><path d="M48 68 40 60l8-2 8 2Z" fill="#fff"/><path d="M48 68v24" stroke="#ef1017" stroke-width="4"/><path d="M34 62v30M62 62v30" stroke="#fff" stroke-width="3" opacity=".5"/></svg></template>
                    </span>
                    <strong class="op-title">{{ title }}</strong>
                    <span class="op-text">{{ text }}</span>
                </label>
            </div>
            <p v-if="form.model === 'owner'" class="pd-lead">
                <button class="ws-link" type="button" :disabled="form.processing" @click="toDashboard">Save and go to Dashboard</button> – you can finish the remaining steps later.
            </p>
            <PdActions :back="back" :busy="form.processing" :error="form.errors.model" />
        </form>
    </OnboardingLayout>
</template>
