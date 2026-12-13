<script setup>
// Live photo from the device camera, returned as a File.
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import Icon from '../ui/Icon.vue';

const emit = defineEmits(['capture', 'close']);
const view = ref('starting');
const video = ref(null);
const photo = ref('');
let stream = null;
let blob = null;

const stop = () => stream?.getTracks().forEach((track) => track.stop());

async function start() {
    view.value = 'starting';
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        view.value = 'live';
        await nextTick();
        video.value.srcObject = stream;
    } catch {
        view.value = 'error';
    }
}

function take() {
    const canvas = document.createElement('canvas');
    canvas.width = video.value.videoWidth;
    canvas.height = video.value.videoHeight;
    if (!canvas.width) return;
    canvas.getContext('2d').drawImage(video.value, 0, 0);
    canvas.toBlob((result) => {
        blob = result;
        photo.value = URL.createObjectURL(result);
        view.value = 'preview';
        stop();
    }, 'image/jpeg', 0.9);
}

const use = () => emit('capture', new File([blob], 'profile-photo.jpg', { type: 'image/jpeg' }));

onMounted(start);
onBeforeUnmount(() => {
    stop();
    if (photo.value) URL.revokeObjectURL(photo.value);
});
</script>

<template>
    <div class="wt-modal" role="dialog" aria-modal="true" aria-label="Capture Profile Photo">
        <div class="wt-modal-card wt-camera">
            <header class="wt-modal-head">
                <div><h2>Capture Profile Photo</h2><p>Keep your face inside the frame.</p></div>
                <button class="wt-modal-close" type="button" aria-label="Close" @click="emit('close')">×</button>
            </header>
            <div class="wt-modal-body">
                <div v-if="view === 'starting'" class="cam-stage cam-msg"><p>Requesting camera permission…</p><small>Allow camera access when your browser asks.</small></div>
                <div v-else-if="view === 'live'" class="cam-stage"><video ref="video" autoplay playsinline muted></video><span class="cam-guide" aria-hidden="true"></span></div>
                <div v-else-if="view === 'preview'" class="cam-stage"><img :src="photo" alt="Photo preview"></div>
                <div v-else class="cam-stage cam-msg cam-error"><Icon name="camera" /><p>The camera could not be opened.</p><small>Allow camera access in your browser settings and check that no other app is using it.</small></div>
            </div>
            <footer class="wt-modal-foot">
                <template v-if="view === 'preview'">
                    <button class="pd-back" type="button" @click="start">Retake</button>
                    <button class="ws-cta" type="button" @click="use"><Icon name="check" /><span>Use Photo</span></button>
                </template>
                <template v-else>
                    <button class="pd-back" type="button" @click="emit('close')">Cancel</button>
                    <button v-if="view === 'live'" class="ws-cta" type="button" @click="take"><Icon name="camera" /><span>Take Photo</span></button>
                    <button v-if="view === 'error'" class="ws-cta" type="button" @click="start"><span>Try Again</span></button>
                </template>
            </footer>
        </div>
    </div>
</template>
