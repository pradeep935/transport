<script setup>
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import SummaryRows from '../../Components/onboarding/SummaryRows.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';

defineProps({ step: String, meta: Object, side: Object, back: String, summary: Array });
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <div class="pd">
            <PdSection v-for="block in summary" :key="block.href" :title="block.label" note="Submitted. View only." icon="check">
                <SummaryRows v-if="block.rows.length" :rows="block.rows" />
                <p v-else>Nothing to show for this step.</p>
            </PdSection>
        </div>
    </OnboardingLayout>
</template>
