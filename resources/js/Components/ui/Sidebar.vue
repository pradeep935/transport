<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import Logo from '../Logo.vue';

const KEY = 'wt-sidebar-collapsed';
// Every page draws its own layout, so the choice is kept in the browser.
const collapsed = ref(localStorage.getItem(KEY) === '1');
const open = ref(false);

const toggle = () => {
    if (window.matchMedia('(max-width: 820px)').matches) {
        open.value = !open.value;
        return;
    }
    collapsed.value = !collapsed.value;
    localStorage.setItem(KEY, collapsed.value ? '1' : '0');
};

// The page behind the phone drawer does not scroll.
watch(open, (isOpen) => (document.body.style.overflow = isOpen ? 'hidden' : ''));
const escape = (event) => {
    if (event.key === 'Escape') {
        open.value = false;
    }
};
onMounted(() => document.addEventListener('keydown', escape));
onBeforeUnmount(() => {
    document.removeEventListener('keydown', escape);
    document.body.style.overflow = '';
});
</script>

<template>
    <aside class="dash-nav db-nav" :class="{ collapsed, open }">
        <div class="db-brand">
            <Link class="db-logo" href="/" aria-label="Wheeltrack home"><Logo size="sm" /></Link>
            <button type="button" class="db-toggle" aria-label="Show or hide menu" title="Show or hide menu" :aria-expanded="!collapsed || open" @click="toggle"><Icon name="menu" /></button>
        </div>
        <div class="db-backdrop" @click="open = false"></div>
        <div class="db-drawer">
            <div class="db-drawer-head">
                <Logo size="sm" />
                <button type="button" class="db-toggle" aria-label="Close menu" @click="open = false">✕</button>
            </div>
            <nav class="db-menu" @click="open = false">
                <slot />
            </nav>
        </div>
    </aside>
</template>
