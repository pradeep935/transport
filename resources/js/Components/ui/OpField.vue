<script setup>
import PasswordInput from '../PasswordInput.vue';
defineOptions({ inheritAttrs: false });
defineProps({ label: String, error: String, options: Array, placeholder: { type: String, default: 'Select' } });
const model = defineModel();
</script>

<template>
    <label class="op-field">
        <span>{{ label }}</span>
        <select v-if="options" v-model="model" v-bind="$attrs">
            <option value="">{{ placeholder }}</option>
            <option v-for="o in options" :key="o.id ?? o" :value="o.id ?? o">{{ o.name ?? o }}</option>
        </select>
        <PasswordInput v-else-if="$attrs.type === 'password'" v-model="model" v-bind="$attrs" />
        <slot v-else><input v-model="model" v-bind="$attrs"></slot>
        <small v-if="error" class="op-error" role="alert">{{ error }}</small>
    </label>
</template>
