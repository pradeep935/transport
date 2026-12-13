<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import OpField from '../../Components/ui/OpField.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import { day } from '../../lib/format';

const props = defineProps({ vehicles: Array, cities: Array, availability: Array });
const today = usePage().props.ws.today;
const options = computed(() => props.vehicles.map((v) => ({ id: v.id, name: v.no })));
const form = useForm({ vehicle_id: '', available_from: '', from_city_id: '', to_city_id: '' });
const submit = () => form.transform((d) => ({ ...d, to_city_id: d.to_city_id || null })).post('/app/post-truck', { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <WorkspaceLayout title="Post Available Truck">
        <Card title="Truck availability">
            <form class="op-form" @submit.prevent="submit">
                <div class="op-grid">
                    <OpField v-model="form.vehicle_id" label="Vehicle" :options="options" required :error="form.errors.vehicle_id" />
                    <OpField v-model="form.available_from" label="Available from (date)" type="date" required :min="today" :error="form.errors.available_from" />
                    <OpField v-model="form.from_city_id" label="Current city" :options="cities" required :error="form.errors.from_city_id" />
                    <OpField v-model="form.to_city_id" label="Preferred destination" :options="cities" placeholder="Anywhere" />
                </div>
                <button class="btn co-small" :disabled="form.processing">Post Availability</button>
            </form>
        </Card>
        <Card title="Posted trucks">
            <DataTable v-slot="{ row }" :headers="['Vehicle', 'Posted by', 'From', 'To', 'Available from']" :rows="availability" empty="No trucks posted as available yet.">
                <td>{{ row.vehicle }}</td><td>{{ row.by }}</td><td>{{ row.from }}</td><td>{{ row.to || 'Anywhere' }}</td><td>{{ day(row.date) }}</td>
            </DataTable>
        </Card>
    </WorkspaceLayout>
</template>
