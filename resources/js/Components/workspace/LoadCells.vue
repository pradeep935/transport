<script setup>
import { day, km, money } from '../../lib/format';

defineProps({ load: Object });
</script>

<script>
export const loadHeaders = ['Load ID / Route', 'Pickup date', 'Est. delivery', 'Load type', 'Material', 'Payload (t)', 'Vehicle / Body', 'Advance', 'Total amount'];
</script>

<template>
    <td><strong>{{ load.from }} → {{ load.to }}</strong><br><small>{{ load.code }} · {{ km(load) }}</small></td>
    <td>{{ day(load.date) }}</td>
    <td>{{ day(load.eta) }}</td>
    <td>{{ load.type }}</td>
    <td>{{ load.material }}</td>
    <td>{{ load.payload }}</td>
    <td>{{ load.vehicle }}<br><small>{{ load.body }}</small></td>
    <td>{{ money(load.advance) }}</td>
    <td>{{ money(load.amount) }}</td>
</template>
