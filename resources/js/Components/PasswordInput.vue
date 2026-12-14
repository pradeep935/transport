<script setup>
import { ref } from 'vue';
import Icon from './ui/Icon.vue';

defineOptions({ inheritAttrs: false });
const model = defineModel();
const visible = ref(false);
</script>

<template>
    <span class="wt-password">
        <input v-model="model" v-bind="$attrs" :type="visible ? 'text' : 'password'">
        <button type="button" class="auth-eye" :aria-label="visible ? 'Hide password' : 'Show password'" :aria-pressed="visible" @click="visible = !visible"><Icon :name="visible ? 'eyeOff' : 'eye'" /></button>
    </span>
</template>
