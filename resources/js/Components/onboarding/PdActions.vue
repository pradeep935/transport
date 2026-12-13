<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '../ui/Icon.vue';

defineProps({ back: String, label: { type: String, default: 'Continue' }, busy: Boolean, error: String, submit: { type: Boolean, default: true } });
defineEmits(['next']);
</script>

<template>
    <div class="co-foot">
        <p v-if="error" class="field-error" role="alert">{{ error }}</p>
        <div class="pd-actions">
            <Link v-if="back" class="pd-back" :href="back"><Icon name="back" /><span>Back</span></Link>
            <span v-else></span>
            <button class="ws-cta pd-next" :type="submit ? 'submit' : 'button'" :disabled="busy" @click="$emit('next')">
                <span class="ws-cta-label">{{ busy ? 'Please wait…' : label }}</span><Icon name="next" />
            </button>
        </div>
    </div>
</template>
