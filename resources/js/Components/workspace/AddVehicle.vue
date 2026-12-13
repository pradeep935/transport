<script setup>
import { useForm } from '@inertiajs/vue3';
import OpField from '../ui/OpField.vue';

defineProps({ options: Object });
const documents = [['rc', 'RC'], ['insurance', 'Insurance'], ['fitness', 'Fitness Certificate'], ['puc', 'PUC']];
const form = useForm({ registration_number: '', vehicle_type_id: '', body_type_id: '', body_length_id: '', payload_class_id: '', permit_type_id: 1, states: '', availability: 1, cargo: [], rc: null, insurance: null, fitness: null, puc: null });
const availability = [{ id: 1, name: 'Available Now' }, { id: 2, name: 'On Trip' }, { id: 7, name: 'Under Maintenance' }];
const submit = (event) => form.post('/app/vehicles', { preserveScroll: true, forceFormData: true, onSuccess: () => { form.reset(); event.target.reset(); } });
</script>

<template>
    <form class="op-form" @submit.prevent="submit">
        <div class="op-grid three">
            <OpField v-model="form.registration_number" label="Vehicle registration number" required placeholder="RJ14AB1234" :error="form.errors.registration_number" />
            <OpField v-model="form.vehicle_type_id" label="Vehicle type" :options="options.vehicle_types" required />
            <OpField v-model="form.body_type_id" label="Body type" :options="options.body_types" required />
            <OpField v-model="form.body_length_id" label="Body length" :options="options.body_lengths" required />
            <OpField v-model="form.payload_class_id" label="Payload capacity" :options="options.payload_classes" required />
            <OpField v-model="form.permit_type_id" label="Operating area (permit)" :options="options.permit_types" required />
            <OpField v-model="form.states" label="Operating states (for state permit)" placeholder="Rajasthan, Gujarat" />
            <OpField v-model="form.availability" label="Availability" :options="availability" required />
            <OpField v-for="[key, label] in documents" :key="key" :label="`${label} upload *`" :error="form.errors[key]">
                <input type="file" required accept=".jpg,.jpeg,.png,.pdf" @change="form[key] = $event.target.files[0]">
            </OpField>
        </div>
        <fieldset class="cargo-pick">
            <legend>Cargo type supported (Can Carry)</legend>
            <label v-for="c in options.cargo_types" :key="c.id"><input v-model="form.cargo" type="checkbox" :value="c.id"><span>{{ c.name }}</span></label>
        </fieldset>
        <p v-if="form.errors.cargo" class="op-error" role="alert">{{ form.errors.cargo }}</p>
        <button class="btn co-small" :disabled="form.processing">Add Vehicle</button>
    </form>
</template>
