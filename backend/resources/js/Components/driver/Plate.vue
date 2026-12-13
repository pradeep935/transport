<script setup>
import Icon from '../ui/Icon.vue';
import Specs from '../ui/Specs.vue';

defineProps({ vehicle: Object, mode: String });
</script>

<template>
    <div class="db-plate"><span class="db-plate-icon"><Icon name="truck" /></span><span><small>Registration Number</small><strong data-no-translate>{{ vehicle.no }}</strong></span></div>
    <Specs :rows="[['Type', vehicle.type], ['Body', vehicle.body], ['Payload', `${vehicle.payload} tons`], ['Mode', mode]]" />
</template>
