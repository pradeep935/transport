<script setup>
import { Link, router } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';
import StageList from '../../Components/onboarding/StageList.vue';
import Icon from '../../Components/ui/Icon.vue';

defineProps({ step: String, meta: Object, side: Object, back: String, state: String, label: String, editable: Boolean, remarks: String, rejected: Array, record: Array, workspace: Boolean });
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <div class="pd">
            <div class="approved-card" :class="{ ok: state === 'approved', bad: state === 'action' }">
                <span class="approved-icon"><Icon :name="state === 'approved' ? 'check' : 'shield'" /></span>
                <div><strong>{{ label }}</strong><span>{{ record[1][1] }}</span></div>
            </div>
            <PdSection v-if="remarks" title="Reviewer Remarks" note="What needs your attention">
                <p>{{ remarks }}</p>
                <p v-if="rejected.length"><strong>Upload again:</strong> {{ rejected.join(', ') }}</p>
            </PdSection>
            <PdSection title="Status Timeline" note="Updated as your registration is reviewed" icon="shield">
                <StageList :stages="[['Registration Submitted', 'ok'], ['Review', state === 'approved' ? 'ok' : 'wait'], ['Approved', state === 'approved' ? 'ok' : 'wait']]" />
            </PdSection>
            <PdSection title="Registration Record" note="Keep these IDs for support requests">
                <dl class="api-grid">
                    <div v-for="[name, value] in record" :key="name"><dt>{{ name }}</dt><dd>{{ value }}</dd></div>
                </dl>
            </PdSection>
            <div class="pd-actions">
                <button class="pd-back" type="button" @click="router.reload()"><span>Refresh Status</span></button>
                <Link v-if="editable" class="ws-cta pd-next" href="/onboarding/review"><span>Review & Resubmit</span><Icon name="next" /></Link>
                <Link v-else-if="workspace" class="ws-cta pd-next" href="/dashboard"><span>Go to Dashboard</span><Icon name="next" /></Link>
            </div>
        </div>
    </OnboardingLayout>
</template>
