<script setup>
import { onMounted, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Card from './ui/Card.vue';
import OpField from './ui/OpField.vue';

const props = defineProps({ url: String, hint: String });
const form = useForm({ current_password: '', password: '', password_confirmation: '' });
const root = ref(null);

// "Change Password" in the account menu lands on this card.
onMounted(() => {
    if (usePage().url.includes('tab=password')) {
        root.value.scrollIntoView();
    }
});

const save = () => form.post(props.url, { preserveScroll: true, onSuccess: () => form.reset(), onError: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <div ref="root">
        <Card title="Change Password">
            <form class="op-form wt-narrow" @submit.prevent="save">
                <OpField v-model="form.current_password" label="Current password" type="password" autocomplete="current-password" :error="form.errors.current_password" required />
                <OpField v-model="form.password" :label="hint" type="password" autocomplete="new-password" :error="form.errors.password" required />
                <OpField v-model="form.password_confirmation" label="Re-enter new password" type="password" autocomplete="new-password" required />
                <button class="btn co-small" :disabled="form.processing">Change Password</button>
            </form>
        </Card>
    </div>
</template>
