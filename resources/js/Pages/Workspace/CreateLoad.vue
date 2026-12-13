<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import OpField from '../../Components/ui/OpField.vue';

const props = defineProps({ options: Object, cities: Array });
const today = usePage().props.ws.today;
const form = useForm({ load_type_id: 1, material_id: '', payload_tons: '', vehicle_type_id: '', body_type_id: '', pickup_city_id: '', drop_city_id: '', pickup_date: '', expected_delivery_date: '', offered_amount: '', advance_amount: '' });

// Same estimate as the server: straight line × 1.3.
const distance = computed(() => {
    const [a, b] = [form.pickup_city_id, form.drop_city_id].map((id) => props.cities.find((c) => c.id === id));
    if (!a || !b) return '';
    const rad = (d) => (d * Math.PI) / 180;
    const h = Math.sin(rad(b.latitude - a.latitude) / 2) ** 2 + Math.cos(rad(a.latitude)) * Math.cos(rad(b.latitude)) * Math.sin(rad(b.longitude - a.longitude) / 2) ** 2;
    return `${Math.round(12742 * Math.asin(Math.sqrt(h)) * 1.3).toLocaleString('en-IN')} km (approx.)`;
});

const submit = () => form.transform((d) => ({ ...d, advance_amount: d.advance_amount === '' ? null : d.advance_amount })).post('/app/loads');
</script>

<template>
    <WorkspaceLayout title="Create Load">
        <Card title="Cargo details">
            <form class="op-form" @submit.prevent="submit">
                <div class="op-grid three">
                    <OpField v-model="form.load_type_id" label="Load type" :options="options.load_types" required :error="form.errors.load_type_id" />
                    <OpField v-model="form.material_id" label="Material" :options="options.materials" required :error="form.errors.material_id" />
                    <OpField v-model="form.payload_tons" label="Payload capacity (tons)" type="number" required min="1" max="60" step="0.5" :error="form.errors.payload_tons" />
                    <OpField v-model="form.vehicle_type_id" label="Vehicle type" :options="options.vehicle_types" required :error="form.errors.vehicle_type_id" />
                    <OpField v-model="form.body_type_id" label="Body type" :options="options.body_types" required :error="form.errors.body_type_id" />
                    <OpField v-model="form.pickup_city_id" label="Pickup city" :options="cities" required :error="form.errors.pickup_city_id" />
                    <OpField v-model="form.drop_city_id" label="Drop city" :options="cities" required :error="form.errors.drop_city_id" />
                    <OpField label="Total distance (auto)" :model-value="distance" readonly placeholder="Select both cities" />
                    <OpField v-model="form.pickup_date" label="Pickup date" type="date" required :min="today" :error="form.errors.pickup_date" />
                    <OpField v-model="form.expected_delivery_date" label="Estimated delivery" type="date" required :min="form.pickup_date || today" :error="form.errors.expected_delivery_date" />
                    <OpField v-model="form.offered_amount" label="Amount (₹)" type="number" required min="1000" step="500" :error="form.errors.offered_amount" />
                    <OpField v-model="form.advance_amount" label="Advance (₹, optional)" type="number" min="0" step="500" :error="form.errors.advance_amount" />
                </div>
                <button class="btn co-small" :disabled="form.processing">Post Load</button>
            </form>
        </Card>
    </WorkspaceLayout>
</template>
