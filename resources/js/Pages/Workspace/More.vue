<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Tabs from '../../Components/ui/Tabs.vue';
import Specs from '../../Components/ui/Specs.vue';
import Badge from '../../Components/ui/Badge.vue';
import AlertList from '../../Components/workspace/AlertList.vue';
import { day } from '../../lib/format';
import { query } from '../../lib/actions';

const props = defineProps({ profile: Object, licence: Object });
const ws = computed(() => usePage().props.ws);
const items = computed(() => [['settings', 'Settings'], ['notifications', 'Notifications'], ['invite', 'Invite'], ...(ws.value.role === 'driver' ? [['drivers', 'My Licence']] : [])]);
const tab = ref(query('tab') ?? 'settings');
const copied = ref(false);

async function copy() {
    const link = `${window.location.origin}/register?ref=${props.profile.referral}`;
    const done = await (navigator.clipboard?.writeText(link).then(() => true, () => false) ?? false);
    if (done) copied.value = true;
    else window.prompt('Copy this link', link);
}
</script>

<template>
    <WorkspaceLayout title="Settings & Invite">
        <Tabs v-model="tab" base="/app/more" :items="items" />
        <Card v-if="tab === 'notifications'" title="Notifications"><AlertList :alerts="ws.alerts" /></Card>
        <Card v-else-if="tab === 'invite'" title="Invite">
            <p>Share your referral code with drivers, transporters and manufacturers.</p>
            <Specs :rows="[['Referral code', profile.referral], ['Invites joined', profile.joined]]" />
            <button type="button" class="btn co-small" @click="copy">{{ copied ? 'Invite link copied' : 'Copy invite link' }}</button>
        </Card>
        <Card v-else-if="tab === 'drivers'" title="Driving licence">
            <Specs v-if="licence" :rows="[['Licence', ''], ['Valid upto', day(licence.valid_transport || licence.valid_non_transport)]]">
                <template #Licence><Badge :tone="licence.verification_status_id === 4 ? 'green' : 'yellow'">{{ licence.verification_status_id === 4 ? 'Verified' : 'Not verified' }}</Badge></template>
            </Specs>
            <p v-else class="co-empty">No licence on record.</p>
        </Card>
        <Card v-else title="Profile">
            <Specs :rows="[['Name', profile.name], ['Your ID', profile.id], ['Language', profile.language], ['Privacy policy', 'Accepted'], ['Other policies', 'Accepted']]" />
        </Card>
    </WorkspaceLayout>
</template>
