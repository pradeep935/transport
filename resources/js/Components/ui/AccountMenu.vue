<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({ initials: String, name: String, role: String, profileUrl: String, logoutUrl: String });
const open = ref(false);
const root = ref(null);

const outside = (event) => {
    if (!root.value.contains(event.target)) {
        open.value = false;
    }
};
const escape = (event) => {
    if (event.key === 'Escape') {
        open.value = false;
    }
};
onMounted(() => {
    document.addEventListener('click', outside);
    document.addEventListener('keydown', escape);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', outside);
    document.removeEventListener('keydown', escape);
});
</script>

<template>
    <div ref="root" class="db-account">
        <button type="button" class="db-account-btn" aria-label="Account menu" :aria-expanded="open" @click="open = !open">
            <span class="db-avatar" data-no-translate>{{ initials }}</span>
            <span class="db-account-name"><strong data-no-translate>{{ name }}</strong><small>{{ role }}</small></span>
            <Icon name="chevron" />
        </button>
        <div v-if="open" class="db-account-menu">
            <div class="db-account-head"><strong data-no-translate>{{ name }}</strong><small>{{ role }}</small></div>
            <Link :href="profileUrl" @click="open = false"><Icon name="person" /><span>My Profile</span></Link>
            <Link :href="`${profileUrl}?tab=password`" @click="open = false"><Icon name="lock" /><span>Change Password</span></Link>
            <button type="button" class="db-account-out" @click="router.post(logoutUrl)"><Icon name="logout" /><span>Logout</span></button>
        </div>
    </div>
</template>
