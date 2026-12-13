<script setup>
import { useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';
import TransporterCard from '../../Components/onboarding/TransporterCard.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String, transporter: Object, driver: Object, confirmed: Boolean });
const form = useForm({ confirm: props.confirmed });
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" @submit.prevent="form.post(`/onboarding/${props.step}`)">
            <PdSection title="Matched Transporter" note="Returned from Wheeltrack transporter records" icon="truck">
                <TransporterCard :transporter="transporter" />
            </PdSection>
            <PdSection title="Driver Association" note="Link your driver profile to this transporter" icon="users">
                <dl class="api-grid">
                    <div><dt>Driver</dt><dd>{{ driver.name }}</dd></div>
                    <div><dt>Mobile Number</dt><dd>{{ driver.mobile }}</dd></div>
                    <div class="wide"><dt>Driving Licence</dt><dd>{{ driver.licence }} · Submitted for Manual Verification</dd></div>
                </dl>
                <label class="pd-check"><input v-model="form.confirm" type="checkbox" name="confirm"><span>I confirm I drive for this transporter and want to link my driver profile to it.</span></label>
            </PdSection>
            <PdActions :back="back" :busy="form.processing" :error="form.errors.confirm" />
        </form>
    </OnboardingLayout>
</template>
