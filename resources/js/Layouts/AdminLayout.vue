<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Icon from '../Components/ui/Icon.vue';
import Logo from '../Components/Logo.vue';

defineProps({ title: String });
const page = usePage();
const admin = computed(() => page.props.admin);
const errors = computed(() => Object.values(page.props.errors));
const menu = computed(() => [['/admin', 'Registrations', 'users'], ['/admin/vehicles', 'Vehicles', 'truck'], ['/admin/reports', 'Reported Posts', 'chat'], ...(admin.value.platformAdmin ? [['/admin/staff', 'Staff', 'idCard'], ['/admin/services', 'Services & Keys', 'gear']] : []), ['/admin/audit', 'Audit Log', 'chart'], ['/admin/security', 'Security', 'shield']]);
const active = (href) => {
    const path = page.url.split('?')[0];
    return href === '/admin' ? path === href || path.startsWith('/admin/accounts') : path.startsWith(href);
};
</script>

<template>
    <Head :title="title" />
    <main class="dashboard db co-dash op-dash">
        <aside class="dash-nav db-nav">
            <Logo size="sm" />
            <nav class="db-menu">
                <Link v-for="[href, label, icon] in menu" :key="href" :href="href" :class="{ active: active(href) }"><Icon :name="icon" /><span>{{ label }}</span></Link>
            </nav>
            <div class="db-user"><span class="db-avatar">{{ admin.name[0] }}</span><span><strong>{{ admin.name }}</strong><small>{{ admin.platformAdmin ? 'Wheeltrack Admin' : 'Wheeltrack Reviewer' }}</small></span></div>
            <button type="button" class="op-logout" @click="router.post('/admin/logout')">Logout</button>
        </aside>
        <section class="dash-main db-main">
            <header class="db-top"><div><p class="db-kicker">Wheeltrack admin</p><h1>{{ title }}</h1></div></header>
            <div class="db-body">
                <p v-if="page.props.flash.status" class="wt-status" role="status">{{ page.props.flash.status }}</p>
                <p v-if="errors.length" class="form-alert" role="alert">{{ errors.join(' ') }}</p>
                <slot />
            </div>
        </section>
    </main>
</template>
