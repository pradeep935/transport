<script setup>
import Modal from '../ui/Modal.vue';
import Specs from '../ui/Specs.vue';
import Badge from '../ui/Badge.vue';
import { day, money, payTone } from '../../lib/format';

defineProps({ load: Object });
defineEmits(['close']);
const print = () => window.print();
</script>

<template>
    <Modal @close="$emit('close')">
        <h2>Invoice {{ load.trip.invoice }}</h2>
        <Specs :rows="[['Load ID', load.code], ['Invoice date', day(load.trip.deliveredOn)], ['Manufacturer', load.maker], ['Transporter / Driver', load.trip.carrier], ['Route', `${load.from} → ${load.to}`], ['Vehicle', load.trip.vehicleNo], ['Total amount', money(load.amount)], ['Paid', money(load.trip.paid)], ['Outstanding', money(load.trip.outstanding)], ['Status', load.trip.payState]]">
            <template #Status><Badge :tone="payTone[load.trip.payState]">{{ load.trip.payState }}</Badge></template>
        </Specs>
        <p><button type="button" class="btn co-small" @click="print">Print / Save PDF</button> <button type="button" class="btn co-small ghost" @click="$emit('close')">Done</button></p>
    </Modal>
</template>
