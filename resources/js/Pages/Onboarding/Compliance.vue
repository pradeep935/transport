<script setup>
import { useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';
import StageList from '../../Components/onboarding/StageList.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String, checks: Array });
const form = useForm({});
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" @submit.prevent="form.post(`/onboarding/${props.step}`)">
            <PdSection title="Automated Compliance Check" note="Each document is checked for validity" icon="shield">
                <StageList :stages="checks.map(([label, ok]) => [label, ok ? 'ok' : 'wait'])" />
            </PdSection>
            <PdActions :back="back" :busy="form.processing" />
        </form>
    </OnboardingLayout>
</template>
