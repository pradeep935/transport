<script setup>
import { onBeforeUnmount, onMounted } from 'vue';

const emit = defineEmits(['close']);
const onKey = (e) => e.key === 'Escape' && emit('close');
onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <div class="op-modal" role="dialog" aria-modal="true">
        <div>
            <slot />
            <button type="button" class="op-close" aria-label="Close" @click="emit('close')">×</button>
        </div>
    </div>
</template>
