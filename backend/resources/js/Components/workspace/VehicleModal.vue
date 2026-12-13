<script setup>
import { computed, ref } from 'vue';
import Modal from '../ui/Modal.vue';
import Specs from '../ui/Specs.vue';
import Badge from '../ui/Badge.vue';
import { send } from '../../lib/actions';

const props = defineProps({ vehicle: Object, editable: Boolean });
const emit = defineEmits(['close']);
const statuses = [[1, 'Available / Idle'], [3, 'Loading Point'], [4, 'Unloading Point'], [5, 'Holding'], [6, 'Break Down'], [7, 'Under maintenance'], [8, 'Inactive']];
const status = ref(props.vehicle.status === 2 ? '' : props.vehicle.status);
const rows = computed(() => [['Vehicle status', props.vehicle.state ?? '—'], ['Driver', props.vehicle.driver || '—'], ['Contact', props.vehicle.phone || '—'], ['GPS', 'Not connected']]);

function save() {
    send(`/app/vehicles/${props.vehicle.id}/status`, { status: status.value });
    emit('close');
}
</script>

<template>
    <Modal @close="$emit('close')">
        <h2>{{ vehicle.no }}</h2>
        <Specs :rows="rows"><template #GPS><Badge tone="yellow">Not connected</Badge></template></Specs>
        <form v-if="editable && !vehicle.onTrip" class="op-row" @submit.prevent="save">
            <select v-model="status" class="op-input" aria-label="Change status" required><option v-for="[id, name] in statuses" :key="id" :value="id">{{ name }}</option></select>
            <button class="btn co-small">Update status</button>
        </form>
    </Modal>
</template>
