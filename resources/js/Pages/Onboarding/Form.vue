<script setup>
import { nextTick, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import OnboardingLayout from '../../Layouts/OnboardingLayout.vue';
import PdActions from '../../Components/onboarding/PdActions.vue';
import PdField from '../../Components/onboarding/PdField.vue';
import PdSection from '../../Components/onboarding/PdSection.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String, sections: Array, values: Object, files: Object, states: Array, cities: Array });

const fields = props.sections.flatMap((s) => s.fields);
const form = useForm({
    ...props.values,
    ...Object.fromEntries(fields.filter((f) => f.type === 'file').map((f) => [f.name, null])),
});

const fetching = ref('');

// A lookup field fills the fields it names from the saved answers. Everything stays editable.
function fetchLookup(field) {
    fetching.value = field.name;
    form.clearErrors(field.name);
    router.post(field.lookup_url, { [field.name]: form[field.name] }, {
        preserveState: true,
        preserveScroll: true,
        onError: (errors) => form.setError(field.name, errors[field.name]),
        onSuccess: () => nextTick(() => [field.name, ...field.fills].filter((name) => name in props.values).forEach((name) => (form[name] = props.values[name]))),
        onFinish: () => (fetching.value = ''),
    });
}

const visible = (field) => (!field.show_when || form[field.show_when[0]] === field.show_when[1]) && (!field.hidden_when || !form[field.hidden_when]);

// A district belongs to its state.
function change(field, value) {
    form[field.name] = value;
    form.clearErrors(field.name);
    if (field.type === 'state') fields.filter((f) => f.state === field.name).forEach((f) => (form[f.name] = ''));
}

const save = () => form.post(`/onboarding/${props.step}`, {
    forceFormData: true,
    // The next step is often this same component: keep what was typed only when there are errors.
    preserveState: 'errors',
    preserveScroll: 'errors',
    onError: () => requestAnimationFrame(() => document.querySelector('.pd .field-error:not(:empty)')?.scrollIntoView({ block: 'center', behavior: 'smooth' })),
});
</script>

<template>
    <OnboardingLayout :step="step" :meta="meta" :side="side" :back="back">
        <form class="pd" novalidate @submit.prevent="save">
            <PdSection v-for="(section, i) in sections" :key="i" :title="section.title" :note="section.note" :icon="section.icon">
                <div class="pd-grid" :class="section.columns > 1 ? `cols-${section.columns}` : ''">
                    <template v-for="field in section.fields" :key="field.name">
                        <template v-if="visible(field)">
                            <PdField :field="field" :model-value="form[field.name]" :saved="files[field.name]" :error="form.errors[field.name]" :states="states" :cities="cities" :values="form" :busy="fetching === field.name" @update:model-value="change(field, $event)" @fetch="fetchLookup(field)" />
                            <PdField v-if="field.expiry && (form[field.name] || files[field.name])" v-model="form[`${field.name}_expiry`]" :field="{ name: `${field.name}_expiry`, label: `${field.label}: valid until`, type: 'date', required: true }" :error="form.errors[`${field.name}_expiry`]" />
                        </template>
                    </template>
                </div>
            </PdSection>
            <PdActions :back="back" :busy="form.processing" />
        </form>
    </OnboardingLayout>
</template>
