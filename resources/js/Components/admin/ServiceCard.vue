<script setup>
import { useForm } from '@inertiajs/vue3';
import Card from '../ui/Card.vue';
import Badge from '../ui/Badge.vue';
import OpField from '../ui/OpField.vue';

const props = defineProps({ service: Object });
const contact = props.service.code === 'contact';
const blank = () => Object.fromEntries(props.service.fields.map((f) => [f.name, f.value]));
const form = useForm({ values: blank(), clear: [], is_active: props.service.active });

const save = () => form.post(`/admin/services/${props.service.code}`, {
    preserveScroll: true,
    // Typed secrets are dropped from the screen once saved.
    onSuccess: () => {
        form.values = blank();
        form.clear = [];
    },
});
const test = () => useForm({}).post('/admin/services/mail/test', { preserveScroll: true });
</script>

<template>
    <Card :title="service.title">
        <template #head>
            <Badge v-if="!contact" :tone="service.active ? 'green' : 'yellow'">{{ service.active ? 'On' : 'Off' }}</Badge>
        </template>
        <p class="subtle">{{ service.note }}<template v-if="!service.connected"> Saved for later: the app does not use this yet.</template></p>
        <form class="op-form" @submit.prevent="save">
            <div class="op-grid">
                <template v-for="field in service.fields" :key="field.name">
                    <div>
                        <OpField v-model="form.values[field.name]" :label="field.label" :type="field.secret ? 'password' : 'text'" :autocomplete="field.secret ? 'new-password' : 'off'"
                            :placeholder="field.secret && field.saved ? 'Saved. Leave blank to keep' : ''" :error="form.errors[`values.${field.name}`]" />
                        <label v-if="field.secret && field.saved" class="wt-check"><input v-model="form.clear" type="checkbox" :value="field.name"><span>Remove the saved value</span></label>
                    </div>
                </template>
            </div>
            <label v-if="!contact" class="wt-check"><input v-model="form.is_active" type="checkbox"><span>Switch on</span></label>
            <div class="wt-actions">
                <button class="btn co-small" :disabled="form.processing">Save</button>
                <button v-if="service.code === 'mail' && service.active" type="button" class="btn co-small ghost" @click="test">Send test email to me</button>
            </div>
        </form>
    </Card>
</template>
