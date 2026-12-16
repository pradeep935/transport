<script setup>
// Draws one field of a registration step according to its type.
import { computed, useId } from 'vue';
import Combo from './Combo.vue';
import DocUpload from './DocUpload.vue';

const props = defineProps({ field: Object, error: String, saved: Object, states: Array, cities: Array, values: Object, busy: Boolean });
defineEmits(['fetch']);
const model = defineModel();
const id = useId();
const digitsOnly = (event) => {
    if (props.field.inputmode === 'numeric') {
        model.value = event.target.value = event.target.value.replace(/\D/g, '');
    }
};

const options = computed(() => {
    if (props.field.type === 'state') return props.states;
    if (props.field.type === 'city') return props.cities.filter((c) => c.state_id === Number(props.values[props.field.state]));
    return props.field.options;
});
const wide = computed(() => props.field.wide || ['checkbox', 'textarea', 'checklist'].includes(props.field.type));
</script>

<template>
    <DocUpload v-if="field.type === 'file'" v-model="model" :class="{ 'wt-wide': wide }" :field="field" :saved="saved" :error="error" />

    <label v-else-if="field.type === 'checkbox'" class="pd-check wt-wide"><input v-model="model" type="checkbox" :name="field.name"><span>{{ field.label }}</span></label>

    <fieldset v-else-if="field.type === 'checklist'" class="cargo-pick">
        <legend>{{ field.label }} <span v-if="field.required" class="req">*</span></legend>
        <label v-for="option in options" :key="option.id"><input v-model="model" type="checkbox" :value="option.id"><span>{{ option.name }}</span></label>
        <p v-if="error" class="field-error" role="alert">{{ error }}</p>
    </fieldset>

    <div v-else class="pd-field" :class="{ 'wt-wide': wide }">
        <label :for="id">{{ field.label }} <span v-if="field.required" class="req">*</span><span v-else-if="field.recommended" class="tag-rec">Recommended</span></label>

        <div v-if="field.type === 'pills'" :id="id" class="lang-switch" role="radiogroup" :aria-label="field.label">
            <label v-for="option in options" :key="option.id" :class="{ selected: model === option.id }"><input v-model="model" type="radio" :name="field.name" :value="option.id"><span>{{ option.name }}</span></label>
        </div>
        <Combo v-else-if="field.type === 'state' || field.type === 'city'" :id="id" v-model="model" :name="field.name" :options="options" :disabled="!options.length" :placeholder="field.type === 'state' ? 'Search state' : options.length ? 'Search district' : 'Select state first'" />
        <select v-else-if="field.type === 'select'" :id="id" v-model="model" :name="field.name">
            <option value="">Select</option>
            <option v-for="option in options" :key="option.id" :value="option.id">{{ option.name }}</option>
        </select>
        <textarea v-else-if="field.type === 'textarea'" :id="id" v-model="model" :name="field.name" rows="3"></textarea>
        <div v-else-if="field.type === 'lookup'" class="pd-aadhaar">
            <input :id="id" v-model="model" :name="field.name" type="text" @input="digitsOnly" :inputmode="field.inputmode" autocomplete="off" :maxlength="field.maxlength" :placeholder="field.placeholder" :autocapitalize="field.upper ? 'characters' : undefined" :class="{ 'wt-upper': field.upper }">
            <button type="button" class="btn co-small" :disabled="busy || String(model || '').trim().length < (field.min_length || 1)" @click="$emit('fetch')">{{ busy ? 'Fetching…' : field.verified_number ? 'Fetch again' : 'Fetch details' }}</button>
        </div>
        <div v-else-if="field.type === 'phone'" class="ws-phone pd-phone">
            <span class="pd-code">+91</span><input :id="id" v-model="model" :name="field.name" type="tel" inputmode="numeric" maxlength="10" placeholder="Enter contact number">
        </div>
        <input v-else :id="id" v-model="model" :name="field.name" :type="field.type" @input="digitsOnly" :inputmode="field.inputmode" :maxlength="field.maxlength" :placeholder="field.placeholder" :autocapitalize="field.upper ? 'characters' : undefined" :class="{ 'wt-upper': field.upper }">

        <p v-if="field.type === 'lookup' && field.verified_number && String(model || '') === field.verified_number && !error" class="pd-verified">Details fetched. You can still correct anything below.</p>
        <p v-if="error" class="field-error" role="alert">{{ error }}</p>
    </div>
</template>
