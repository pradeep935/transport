<script setup>
defineProps({ size: { type: String, default: 'xl' } });
</script>

<template>
    <span class="wt-logo" :class="`wt-logo-${size}`">
        <span class="wt-logo-row"><span class="wt-pin"></span><span class="wt-word"><span>Wheel</span><span class="brand-red">track</span></span></span>
        <span class="wt-tagline">Smarter tracking. Safer roads.</span>
    </span>
</template>
