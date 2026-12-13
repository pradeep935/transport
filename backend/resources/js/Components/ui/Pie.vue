<script setup>
defineProps({ percent: Number, label: String });
</script>

<template>
    <figure class="op-pie-wrap">
        <span class="op-pie" :style="{ '--p': percent ?? 0 }"><b>{{ percent === null ? '—' : `${percent}%` }}</b></span>
        <figcaption>{{ label }}</figcaption>
    </figure>
</template>
