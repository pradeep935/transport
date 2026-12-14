<script setup>
import LangSwitch from '../../Components/LangSwitch.vue';
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Card from '../../Components/ui/Card.vue';
import Specs from '../../Components/ui/Specs.vue';
import Badge from '../../Components/ui/Badge.vue';
import Icon from '../../Components/ui/Icon.vue';
import Sidebar from '../../Components/ui/Sidebar.vue';
import AccountMenu from '../../Components/ui/AccountMenu.vue';
import CallLink from '../../Components/public/CallLink.vue';
import DocumentList from '../../Components/driver/DocumentList.vue';
import Plate from '../../Components/driver/Plate.vue';

const props = defineProps({ driver: Object, association: Object, vehicle: Object, documents: Array, licenceVerified: Boolean, trip: Object, threads: Array, activation: Object, toSendAgain: Number });
const nav = [['Dashboard', 'grid', 'overview'], ['My Profile', 'driver', 'profile'], ['My Vehicle', 'truck', 'vehicle'], ['Documents', 'idCard', 'documents'], ['Status', 'shield', 'status'], ['Messages', 'chat', 'messages']];
const approved = computed(() => Boolean(props.association?.approved));
const initials = computed(() => props.driver.name.split(' ').map((w) => w[0]).join('').slice(0, 2).toUpperCase());

const next = computed(() => {
    if (!props.activation.active) {
        return props.activation.status === 'Pending review'
            ? ['Waiting for Wheeltrack activation', 'Wheeltrack is checking your documents. You can be put on a trip after activation.', '']
            : ['Your account is not active', 'Contact Wheeltrack support. You cannot be put on a trip.', ''];
    }
    if (!approved.value) {
        return props.association?.status === 'Pending'
            ? ['Waiting for transporter approval', 'You can start once your transporter approves your request.', '']
            : ['No transporter yet', 'Send a request to your transporter from registration.', ''];
    }
    if (props.trip) return ['You have a trip', 'The details are under My Trip.', 'ok'];
    return props.vehicle
        ? ['You are ready to start', 'Your profile is approved and a vehicle is assigned. Contact your transporter for your first trip.', 'ok']
        : ['Waiting for vehicle assignment', 'Your transporter will assign a vehicle to you. It will appear here automatically.', ''];
});

const checklist = computed(() => [
    ['Mobile number verified', true],
    ['Email verified', true],
    ['Driving licence verified', props.licenceVerified],
    ['Terms accepted', true],
    ['Transporter approval', approved.value],
    ['Wheeltrack activation', props.activation.active],
    ['Vehicle assigned by transporter', Boolean(props.vehicle)],
]);

const drafts = reactive({});
function reply(id) {
    router.post(`/driver/messages/${id}`, { body: drafts[id] }, { preserveScroll: true, onSuccess: () => (drafts[id] = '') });
}
</script>

<template>
    <Head title="Driver dashboard" />
    <main class="dashboard db">
        <Sidebar :initials="initials" :name="driver.name" role="Transporter Driver" profile-url="/account" logout-url="/logout">
            <a v-for="([label, icon, id], i) in nav" :key="id" :title="label" :class="{ active: i === 0 }" :href="`#${id}`"><Icon :name="icon" /><span>{{ label }}</span></a>
        </Sidebar>
        <section class="dash-main db-main">
            <header class="db-top">
                <div><p class="db-kicker">Transporter driver dashboard</p><h1><span>Welcome,</span> <span data-no-translate>{{ driver.name }}</span></h1></div>
                <div class="db-actions"><LangSwitch /><CallLink /><AccountMenu :initials="initials" :name="driver.name" role="Transporter Driver" profile-url="/account" logout-url="/logout" /></div>
            </header>
            <div id="overview" class="db-body">
                <p v-if="usePage().props.flash.status" class="wt-status" role="status">{{ usePage().props.flash.status }}</p>
                <div class="db-next" :class="next[2]"><span class="db-next-icon"><Icon :name="next[2] ? 'check' : 'shield'" /></span><span><strong>{{ next[0] }}</strong><small>{{ next[1] }}</small></span></div>
                <p v-if="toSendAgain" class="notice warning">Some documents were rejected or have expired. <Link class="wt-link" href="/my-documents">Send them again</Link></p>
                <p v-if="!approved && association?.status !== 'Pending'"><Link class="btn co-small" href="/onboarding">Choose a transporter</Link></p>

                <div class="db-grid">
                    <Card v-if="trip" title="My Trip">
                        <template #head><Badge tone="yellow">{{ trip.status }}</Badge></template>
                        <Specs :rows="[['Load', trip.code], ['From', trip.from], ['To', trip.to], ['Pickup date', trip.pickup], ['Deliver by', trip.due]]" />
                    </Card>
                    <Card id="profile" title="My Profile">
                        <template #head><Badge :tone="activation.active ? 'green' : 'yellow'">{{ activation.status }}</Badge></template>
                        <Specs :rows="[['Driver ID', driver.id], ['Mobile Number', driver.mobile], ['Email Address', driver.email], ['Date of Birth', driver.dob], ['Gender', driver.gender], ['Preferred Language', driver.language], ['Emergency Contact', driver.emergency ?? '—'], ['Current Address', driver.address]]" />
                    </Card>
                    <Card title="My Transporter">
                        <Specs v-if="association" :rows="[['Company', association.company], ['Transporter ID', association.id], ['Contact Number', association.contact], ['Email Address', association.email], ['Request', association.status], ['Requested On', association.requestedOn], ['Approved On', association.decidedOn ?? '—']]" />
                        <p v-else class="co-empty">No request sent yet.</p>
                    </Card>
                    <Card id="vehicle" title="My Vehicle">
                        <template #head><Badge :tone="vehicle ? 'yellow' : ''">{{ vehicle ? 'Read Only' : 'Not assigned' }}</Badge></template>
                        <template v-if="vehicle">
                            <Plate :vehicle="vehicle" mode="Read-only transporter vehicle" />
                            <p class="db-note"><Icon name="lock" /><span>Only your transporter can assign or change this vehicle.</span></p>
                        </template>
                        <div v-else class="db-empty"><span class="db-empty-icon"><Icon name="truck" /></span><strong>No vehicle assigned yet</strong><span>Your transporter will assign a vehicle to you. It will appear here automatically.</span></div>
                    </Card>
                    <Card id="documents" title="Documents">
                        <template #head><Link class="btn co-small ghost" href="/my-documents">Manage documents</Link></template>
                        <DocumentList :documents="documents" />
                    </Card>
                    <Card id="status" title="Account Status">
                        <ol class="id-flow">
                            <li v-for="([label, ok], i) in checklist" :key="label" class="id-stage" :class="ok ? 'is-done' : 'is-pending'">
                                <span class="id-dot">{{ ok ? '✓' : i + 1 }}</span><span class="id-label">{{ label }}</span><Badge :tone="ok ? 'green' : 'yellow'">{{ ok ? 'Completed' : 'Pending' }}</Badge>
                            </li>
                        </ol>
                    </Card>
                    <Card id="messages" title="Messages">
                        <p v-if="!threads.length" class="co-empty">No messages yet.</p>
                        <div v-for="thread in threads" :key="thread.id">
                            <p><strong data-no-translate>{{ thread.with }}</strong> · <span data-no-translate>{{ thread.ref }}</span></p>
                            <p v-for="m in thread.items" :key="m.id" data-no-translate>{{ m.me ? 'You' : thread.with }}: {{ m.text }}</p>
                            <form class="op-row" @submit.prevent="reply(thread.id)">
                                <input v-model="drafts[thread.id]" class="op-input" maxlength="2000" required aria-label="Message">
                                <button class="btn co-small">Send</button>
                            </form>
                        </div>
                    </Card>
                </div>
            </div>
        </section>
    </main>
</template>
