<script setup>
defineProps({ items: Array });
const active = defineModel({ type: String });
</script>

<template>
    <div class="co-filter">
        <button v-for="item in items" :key="item" type="button" class="op-chip" :class="{ active: item === active }" :aria-pressed="item === active" @click="active = item">{{ item }}</button>
    </div>
</template>
