<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Icon from '../Components/ui/Icon.vue';
import Sidebar from '../Components/ui/Sidebar.vue';
import AccountMenu from '../Components/ui/AccountMenu.vue';

defineProps({ title: String });
const page = usePage();
const admin = computed(() => page.props.admin);
const errors = computed(() => Object.values(page.props.errors));
// [section, [screen, label, icon]...]
const menu = computed(() => [
    ['Overview', [['/admin', 'Dashboard', 'grid']]],
    ['Operations', [['/admin/accounts', 'Registrations', 'users'], ['/admin/loads', 'Loads', 'box'], ['/admin/trips', 'Trips & Payments', 'route'], ['/admin/trucks', 'Trucks', 'truck'], ['/admin/drivers', 'Drivers', 'driver'], ['/admin/documents', 'Documents & KYC', 'shield']]],
    ['Control', [['/admin/reports', 'Reported Posts', 'chat'], ...(admin.value.platformAdmin ? [['/admin/staff', 'Staff', 'idCard'], ['/admin/services', 'Services & Keys', 'gear']] : []), ['/admin/audit', 'Audit Log', 'chart']]],
]);
const active = (href) => {
    const path = page.url.split('?')[0];
    // The truck approval queue belongs to "Trucks".
    if (href === '/admin/trucks' && path === '/admin/vehicles') {
        return true;
    }

    return href === '/admin' ? path === href : path.startsWith(href);
};
</script>

<template>
    <Head :title="title" />
    <main class="dashboard db co-dash op-dash">
        <Sidebar :initials="admin.name[0]" :name="admin.name" :role="admin.platformAdmin ? 'Wheeltrack Admin' : 'Wheeltrack Reviewer'" profile-url="/admin/profile" logout-url="/admin/logout">
            <template v-for="[section, items] in menu" :key="section">
                <p class="db-group"><span>{{ section }}</span></p>
                <Link v-for="[href, label, icon] in items" :key="href" :href="href" :title="label" :class="{ active: active(href) }">
                    <Icon :name="icon" /><span>{{ label }}</span><b v-if="admin.pending[href]" class="db-count" data-no-translate>{{ admin.pending[href] }}</b>
                </Link>
            </template>
        </Sidebar>
        <section class="dash-main db-main">
            <header class="db-top">
                <div><p class="db-kicker">Wheeltrack admin</p><h1>{{ title }}</h1></div>
                <div class="db-actions"><AccountMenu :initials="admin.name[0]" :name="admin.name" :role="admin.platformAdmin ? 'Wheeltrack Admin' : 'Wheeltrack Reviewer'" profile-url="/admin/profile" logout-url="/admin/logout" /></div>
            </header>
            <div class="db-body">
                <p v-if="page.props.flash.status" class="wt-status" role="status">{{ page.props.flash.status }}</p>
                <p v-if="errors.length" class="form-alert" role="alert">{{ errors.join(' ') }}</p>
                <slot />
            </div>
        </section>
    </main>
</template>
