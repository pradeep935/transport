<script setup>
import { useId } from 'vue';
import PasswordInput from './PasswordInput.vue';

defineProps({ label: String, error: String });
const model = defineModel();
const id = useId();
</script>

<template>
    <div class="auth-field">
        <label :for="id">{{ label }}</label>
        <div class="auth-input" :class="{ invalid: error }">
            <slot :id="id">
                <PasswordInput v-if="$attrs.type === 'password'" :id="id" v-model="model" v-bind="$attrs" :aria-invalid="Boolean(error)" :aria-describedby="`${id}-error`" />
                <input v-else :id="id" v-model="model" v-bind="$attrs" :aria-invalid="Boolean(error)" :aria-describedby="`${id}-error`">
            </slot>
        </div>
        <p :id="`${id}-error`" class="field-error" role="alert">{{ error }}</p>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>
