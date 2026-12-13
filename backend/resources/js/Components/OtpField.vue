<script setup>
import Field from './Field.vue';

defineProps({ label: { type: String, default: 'One-Time Password' }, error: String });
const model = defineModel();
</script>

<template>
    <Field v-model="model" :label="label" :error="error" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 digit OTP" required />
</template>
