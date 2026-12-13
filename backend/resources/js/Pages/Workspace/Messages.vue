<script setup>
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import { query } from '../../lib/actions';

const props = defineProps({ threads: Array });
// Tab key = conversation type ID.
const items = [['1', 'Load conversations'], ['2', 'Trip conversations'], ['3', 'Driver conversations']];
const tab = ref(query('tab') ?? '1');
const shown = computed(() => props.threads.filter((t) => String(t.type) === tab.value));
const drafts = reactive({});

function sendMessage(thread) {
    router.post(`/app/messages/${thread.id}`, { body: drafts[thread.id] }, { preserveScroll: true, preserveState: true, onSuccess: () => (drafts[thread.id] = '') });
}
</script>

<template>
    <WorkspaceLayout title="Messages">
        <Tabs v-model="tab" base="/app/messages" :items="items" />
        <Card v-for="thread in shown" :key="thread.id" :title="thread.with">
            <template #title>{{ thread.with }} <small>{{ thread.ref }}</small></template>
            <div class="op-chat">
                <p v-for="m in thread.items" :key="m.id" :class="{ me: m.me }">{{ m.text }}</p>
                <p v-if="!thread.items.length" class="co-empty">No messages yet.</p>
            </div>
            <form class="op-row" @submit.prevent="sendMessage(thread)">
                <input v-model="drafts[thread.id]" class="op-input" required maxlength="2000" placeholder="Type a message" autocomplete="off" aria-label="Message">
                <button class="btn co-small">Send</button>
            </form>
        </Card>
        <p v-if="!shown.length" class="co-empty">No conversations yet. A thread opens when a bid is placed, accepted or a driver is assigned.</p>
    </WorkspaceLayout>
</template>
