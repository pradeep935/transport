<script setup>
import { useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';
import StageList from '../../Components/onboarding/StageList.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String, stages: Array });
const form = useForm({});
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" @submit.prevent="form.post(`/onboarding/${props.step}`)">
            <PdSection title="Verification Progress" note="Each check completes in this order" icon="shield">
                <StageList :stages="stages" />
                <p class="notice">Online Aadhaar verification is not connected yet. Wheeltrack checks your ID proof and photo before approval.</p>
            </PdSection>
            <PdActions :back="back" :busy="form.processing" />
        </form>
    </OnboardingLayout>
</template>
