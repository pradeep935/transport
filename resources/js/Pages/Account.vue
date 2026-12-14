<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../Layouts/WorkspaceLayout.vue';
import Card from '../Components/ui/Card.vue';
import PasswordForm from '../Components/PasswordForm.vue';

defineProps({ account: Object });
const page = usePage();
const inWorkspace = computed(() => Boolean(page.props.ws));
</script>

<template>
    <component :is="inWorkspace ? WorkspaceLayout : 'main'" v-bind="inWorkspace ? { title: 'My Profile' } : { class: 'wt-account' }">
        <template v-if="!inWorkspace">
            <Head title="My Profile" />
            <Link class="wt-link" href="/dashboard">Back to dashboard</Link>
            <p v-if="page.props.flash.status" class="wt-status" role="status">{{ page.props.flash.status }}</p>
        </template>
        <Card title="Profile">
            <dl class="wt-facts">
                <div><dt>Name</dt><dd data-no-translate>{{ account.name }}</dd></div>
                <div><dt>Mobile</dt><dd data-no-translate>{{ account.mobile }}</dd></div>
                <div><dt>Email</dt><dd data-no-translate>{{ account.email }}</dd></div>
            </dl>
        </Card>
        <PasswordForm url="/account/password" hint="New password (8+ letters and numbers)" />
    </component>
</template>
