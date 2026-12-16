<script setup>
import Icon from '../ui/Icon.vue';

defineProps({ rows: Array });
</script>

<template>
    <dl class="rv-grid">
        <div v-for="[label, value, file] in rows" :key="label" :class="{ 'rv-file': file }">
            <dt>{{ label }}</dt>
            <dd v-if="file">
                <span class="rv-name"><Icon name="idCard" /><span>{{ value }}</span></span>
                <a class="rv-view" :href="file" target="_blank" rel="noopener">View</a>
            </dd>
            <dd v-else>{{ value }}</dd>
        </div>
    </dl>
</template>
