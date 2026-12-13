<script setup>
import { reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Details from '../../Components/admin/Details.vue';
import Documents from '../../Components/admin/Documents.vue';

defineProps({ vehicles: Array });
const remarks = reactive({});
const decide = (vehicle, approve) => router.post(`/admin/vehicles/${vehicle.id}`, { approve, remarks: remarks[vehicle.id] ?? '' }, { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Vehicles">
        <p v-if="!vehicles.length" class="co-empty">No vehicles are waiting for approval.</p>
        <template v-for="vehicle in vehicles" :key="vehicle.id">
            <p><strong><Link :href="`/admin/accounts/${vehicle.partyId}`">{{ vehicle.owner }}</Link></strong></p>
            <Details :block="vehicle" />
            <Card title="Vehicle documents">
                <Documents :documents="vehicle.documents" />
                <div class="pd-field">
                    <label :for="`remarks-${vehicle.id}`">Remarks (required to reject)</label>
                    <textarea :id="`remarks-${vehicle.id}`" v-model="remarks[vehicle.id]" rows="2" maxlength="1000"></textarea>
                </div>
                <div class="wt-actions">
                    <button type="button" class="btn co-small" @click="decide(vehicle, true)">Approve</button>
                    <button type="button" class="btn co-small ghost" @click="decide(vehicle, false)">Reject</button>
                </div>
            </Card>
        </template>
    </AdminLayout>
</template>
