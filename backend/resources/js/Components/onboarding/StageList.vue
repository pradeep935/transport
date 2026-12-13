<script setup>
import Badge from '../ui/Badge.vue';
import Icon from '../ui/Icon.vue';

// Each stage: [label, "ok" | "manual" | "wait"].
defineProps({ stages: Array });
const tone = { ok: ['Completed', 'green'], manual: ['Manual review', 'yellow'], wait: ['Pending', 'yellow'] };
</script>

<template>
    <ol class="id-flow">
        <li v-for="([label, state], i) in stages" :key="label" class="id-stage" :class="state === 'ok' ? 'is-done' : 'is-pending'">
            <span class="id-dot"><Icon v-if="state === 'ok'" name="check" /><template v-else>{{ i + 1 }}</template></span>
            <span class="id-label">{{ label }}</span>
            <Badge :tone="tone[state][1]">{{ tone[state][0] }}</Badge>
        </li>
    </ol>
</template>
