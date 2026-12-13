<script setup>
defineProps({ rows: Array });
</script>

<template>
    <dl class="db-specs"><div v-for="[label, value] in rows" :key="label"><dt>{{ label }}</dt><dd><slot :name="label">{{ value }}</slot></dd></div></dl>
</template>
