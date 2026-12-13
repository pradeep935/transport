<script setup>
import Chips from '../ui/Chips.vue';
import OpField from '../ui/OpField.vue';
import { PERIODS } from '../../lib/period';

const period = defineModel({ type: Object });
</script>

<template>
    <Chips v-model="period.name" :items="PERIODS" />
    <div v-if="period.name === 'Custom'" class="op-row">
        <OpField v-model="period.from" label="From" type="date" />
        <OpField v-model="period.to" label="To" type="date" />
    </div>
</template>
