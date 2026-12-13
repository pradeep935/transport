<script setup>
// One document: what is already uploaded, or the newly chosen file.
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import CameraCapture from './CameraCapture.vue';
import Icon from '../ui/Icon.vue';

const props = defineProps({ field: Object, saved: Object, error: String });
const model = defineModel();
const input = ref(null);
const camera = ref(false);
const preview = ref('');

watch(model, (file) => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = file?.type.startsWith('image/') ? URL.createObjectURL(file) : '';
});
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value));

const done = computed(() => Boolean(model.value || props.saved));
const note = computed(() => model.value?.name || props.saved?.name || 'PDF, JPG or PNG • Max 5 MB');
const image = computed(() => preview.value || (props.saved?.image ? props.saved.url : ''));

function captured(file) {
    model.value = file;
    camera.value = false;
}
</script>

<template>
    <div v-if="field.camera" class="pd-photo" :class="{ done }">
        <span class="pd-avatar"><img v-if="image" :src="image" alt="Profile photo"><Icon v-else name="camera" /></span>
        <div class="pd-photo-text">
            <strong>{{ field.label }} <span v-if="field.required" class="req">*</span></strong>
            <span>{{ done ? 'Profile photo captured ✓' : 'Take a live photo with your camera.' }}</span>
            <button class="pd-upload-btn" type="button" @click="camera = true"><Icon name="camera" /><span>{{ done ? 'Retake Photo' : 'Capture Photo' }}</span></button>
            <p v-if="error" class="field-error" role="alert">{{ error }}</p>
        </div>
        <small class="pd-photo-note">Face the camera in good light • No cap or sunglasses</small>
        <CameraCapture v-if="camera" @capture="captured" @close="camera = false" />
    </div>
    <div v-else>
        <div class="doc-up" :class="{ done }">
            <span class="doc-icon"><Icon :name="done ? 'check' : 'upload'" /></span>
            <span class="doc-text">
                <strong>{{ field.label }} <span v-if="field.required" class="req">*</span><span v-else class="tag-rec">Optional</span></strong>
                <small>{{ note }} <a v-if="saved && !model" :href="saved.url" target="_blank" rel="noopener">View</a></small>
            </span>
            <button class="pd-upload-btn" type="button" @click="input.click()">{{ done ? 'Replace' : 'Upload' }}</button>
            <input ref="input" type="file" accept=".jpg,.jpeg,.png,.pdf" hidden :data-file="field.name" @change="model = $event.target.files[0]">
        </div>
        <p v-if="error" class="field-error" role="alert">{{ error }}</p>
    </div>
</template>
