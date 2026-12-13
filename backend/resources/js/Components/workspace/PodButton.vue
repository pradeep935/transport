<script setup>
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({ tripId: Number });

function upload(event) {
    const pod = event.target.files[0];
    if (pod) router.post(`/app/trips/${props.tripId}/pod`, { pod }, { preserveScroll: true, forceFormData: true });
    event.target.value = '';
}
</script>

<template>
    <label class="btn co-small">Upload POD<input type="file" class="wt-file" accept=".jpg,.jpeg,.png,.pdf" @change="upload"></label>
</template>
