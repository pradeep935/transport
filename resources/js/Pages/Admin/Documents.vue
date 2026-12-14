<script setup>
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Pager from '../../Components/ui/Pager.vue';
import Documents from '../../Components/admin/Documents.vue';
import ListFilters from '../../Components/admin/ListFilters.vue';

defineProps({ list: Object, state: String, search: String, states: Object });
</script>

<template>
    <AdminLayout title="Documents & KYC">
        <ListFilters :key="state + search" url="/admin/documents" param="state" :tabs="Object.entries(states)" :active="state" :search="search" placeholder="Search name, truck or document" />
        <Card title="Documents">
            <Documents :documents="list.data" show-owner />
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
