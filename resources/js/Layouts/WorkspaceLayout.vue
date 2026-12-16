<script setup>
import LangSwitch from '../Components/LangSwitch.vue';
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Icon from '../Components/ui/Icon.vue';
import Sidebar from '../Components/ui/Sidebar.vue';
import AccountMenu from '../Components/ui/AccountMenu.vue';

defineProps({ title: String });
const page = usePage();
const ws = computed(() => page.props.ws);
const errors = computed(() => Object.values(page.props.errors));
const contact = computed(() => page.props.contact);
const phone = computed(() => contact.value.phone?.replace(/[^+0-9]/g, ''));

// [screen, label, icon, permission]
const company = () => [['company/profile', 'Company Profile', 'factory', 'profile'], ['company/representatives', 'Representatives', 'driver', 'representatives'], ['company/assignments', 'Vehicle Assignment', 'handshake', 'assignments'], ['company/documents', 'Documents & Compliance', 'idCard', 'documents'], ['company/audit', 'Audit Log', 'shield', 'audit']];
const menus = {
    transporter: [['home', 'Home', 'home'], ['loads', 'Loads', 'box', 'loads'], ['track', 'Track', 'pin', 'trips'], ['fleet', 'Fleet', 'truck', 'vehicles'], ['trips', 'Trips', 'route', 'trips'], ['messages', 'Messages', 'chat', 'messages'], ['analytics', 'Analytics', 'chart', 'overview'], ['payments', 'Payment & Invoice', 'rupee', 'payments'], ['community', 'Community', 'users'], ...company(), ['more', 'Settings & Invite', 'gear']],
    driver: [['dashboard', 'Dashboard', 'grid'], ['loads', 'Loads', 'box'], ['track', 'Track', 'pin'], ['trips', 'Trips', 'route'], ['messages', 'Messages', 'chat'], ['payments', 'Payment & Invoice', 'rupee'], ['community', 'Community', 'users'], ['home', 'Alerts & Feed', 'bell'], ['my-documents', 'My Documents', 'idCard'], ['more', 'Settings & Invite', 'gear']],
    manufacturer: [['home', 'Home', 'home'], ['create-load', 'Create Load', 'plus', 'loads'], ['loads', 'Loads', 'box', 'loads'], ['track', 'Track', 'pin', 'trips'], ['trips', 'Trips', 'route', 'trips'], ['messages', 'Messages', 'chat', 'messages'], ['analytics', 'Analytics', 'chart', 'overview'], ['payments', 'Payment & Invoice', 'rupee', 'payments'], ['community', 'Community', 'users'], ...company().filter(([screen]) => screen !== 'company/assignments'), ['more', 'Settings & Invite', 'gear']],
};
const menu = computed(() => menus[ws.value.role].filter(([, , , permission]) => !permission || ws.value.permissions.includes(permission)));
const section = (screen) => (screen.startsWith('company/') ? 'Company' : screen === 'more' ? 'Account' : 'Menu');
const href = (screen) => (screen.startsWith('/') ? screen : `/app/${screen}`);
const active = (screen) => {
    const path = page.url.split('?')[0];
    return path === href(screen) || path.startsWith(`${href(screen)}/`);
};
const titles = { transporter: ['Transporter', 'Transporter ID'], driver: ['Owner Driver', 'Driver ID'], manufacturer: ['Manufacturer / Supplier', 'Manufacturer ID'] };
const initials = computed(() => ws.value.company.split(' ').map((w) => w[0]).join('').slice(0, 2));
</script>

<template>
    <Head :title="title" />
    <main class="dashboard db co-dash op-dash">
        <Sidebar :initials="initials" :name="ws.company" :role="titles[ws.role][0]" profile-url="/app/account" logout-url="/logout">
            <template v-for="([screen, label, icon], index) in menu" :key="screen">
                <p v-if="index === 0 || section(screen) !== section(menu[index - 1][0])" class="db-group"><span>{{ section(screen) }}</span></p>
                <Link :href="href(screen)" :title="label" :class="{ active: active(screen) }"><Icon :name="icon" /><span>{{ label }}</span></Link>
            </template>
        </Sidebar>
        <section class="dash-main db-main">
            <header class="db-top">
                <div><p class="db-kicker">{{ titles[ws.role][1] }}: {{ ws.id }}</p><h1>{{ title }}</h1></div>
                <div class="db-actions">
                    <LangSwitch />
                    <Link class="op-icon-btn" href="/app/more?tab=notifications" aria-label="Notifications"><Icon name="bell" /><i v-if="ws.alerts.length">{{ ws.alerts.length }}</i></Link>
                    <a v-if="phone" class="op-call" :href="`tel:${phone}`"><Icon name="phone" /><span>Call Us</span></a>
                    <AccountMenu :initials="initials" :name="ws.company" :role="titles[ws.role][0]" profile-url="/app/account" logout-url="/logout" />
                </div>
            </header>
            <div class="db-body">
                <p v-if="ws.suspended" class="notice warning">Your account is suspended. You can look around; contact Wheeltrack support.</p>
                <p v-else-if="ws.registering" class="notice">Your registration is not finished. Complete it to get approved. <Link href="/onboarding"><strong>Continue registration</strong></Link></p>
                <p v-else-if="!ws.approved" class="notice">Your account is waiting for admin approval. You can look around; posting and bidding open after approval.</p>
                <p v-if="page.props.flash.status" class="wt-status" role="status">{{ page.props.flash.status }}</p>
                <p v-if="errors.length" class="form-alert" role="alert">{{ errors.join(' ') }}</p>
                <slot />
                <footer class="op-foot">
                    <a v-if="phone" :href="`tel:${phone}`">Connect us</a>
                    <a v-if="contact.about_url" :href="contact.about_url">About us</a>
                    <a href="/partners">Business</a>
                    <a v-if="phone" :href="`tel:${phone}`">Help</a>
                    <a v-if="contact.instagram_url" :href="contact.instagram_url" target="_blank" rel="noopener">Instagram</a>
                    <a v-if="contact.linkedin_url" :href="contact.linkedin_url" target="_blank" rel="noopener">LinkedIn</a>
                    <a href="/">Company website</a>
                    <a v-if="contact.email" :href="`mailto:${contact.email}`">Mail us</a>
                </footer>
            </div>
        </section>
    </main>
</template>
