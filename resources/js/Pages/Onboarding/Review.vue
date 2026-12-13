<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';
import TransporterCard from '../../Components/onboarding/TransporterCard.vue';
import Badge from '../../Components/ui/Badge.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String, summary: Array, transporter: Object });
const form = useForm({ declaration: false });
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" @submit.prevent="form.post(`/onboarding/${props.step}`)">
            <PdSection v-for="block in summary" :key="block.href" :title="block.label" :note="block.done ? 'Ready' : 'Needs attention'" :icon="block.done ? 'check' : 'idCard'">
                <dl v-if="block.rows.length" class="api-grid">
                    <div v-for="[label, value] in block.rows" :key="label"><dt>{{ label }}</dt><dd>{{ value }}</dd></div>
                </dl>
                <p><Badge :tone="block.done ? 'green' : 'yellow'">{{ block.done ? 'Ready' : 'Pending' }}</Badge> <Link class="btn ghost" :href="block.href">Edit</Link></p>
            </PdSection>
            <PdSection v-if="transporter" title="Transporter" note="The association request will be sent here" icon="truck">
                <TransporterCard :transporter="transporter" />
            </PdSection>
            <label class="pd-check"><input v-model="form.declaration" type="checkbox" name="declaration"><span>I declare that the information and documents given here are true, and I will tell Wheeltrack about any change.</span></label>
            <PdActions :back="back" :busy="form.processing" :error="form.errors.declaration" label="Submit for Review" />
        </form>
    </OnboardingLayout>
</template>
