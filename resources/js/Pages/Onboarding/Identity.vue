<script setup>
import { useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';
import Icon from '../../Components/ui/Icon.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String });
const form = useForm({});
const checks = ['Your ID proof and profile photo from Personal Details', 'Your driving licence, which you add in the next step'];
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" @submit.prevent="form.post(`/onboarding/${props.step}`)">
            <PdSection title="Nothing to do here" note="Wheeltrack reviews your identity after you submit" icon="shield">
                <p class="pd-lead">Our team checks these by hand before your account is approved:</p>
                <ul class="pd-points">
                    <li v-for="check in checks" :key="check"><Icon name="check" /><span>{{ check }}</span></li>
                </ul>
                <p class="notice">You will see the result on your approval status page. Tap Continue to go on.</p>
            </PdSection>
            <PdActions :back="back" :busy="form.processing" />
        </form>
    </OnboardingLayout>
</template>
