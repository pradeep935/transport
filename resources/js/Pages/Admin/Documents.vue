<script setup>
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Pager from '../../Components/ui/Pager.vue';
import Documents from '../../Components/admin/Documents.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';
import { choices } from '../../lib/options';

const props = defineProps({ list: Object, state: String, search: String, states: Object, partyType: Number, partyTypes: Array, documentType: Number, documentTypes: Array, perPage: Number });
const selects = [
    { param: 'state', label: 'Status', value: props.state, default: 'waiting', options: Object.entries(props.states) },
    { param: 'party_type', label: 'Account type', value: props.partyType, default: 0, options: choices(props.partyTypes, 'All types') },
    { param: 'document_type', label: 'Document type', value: props.documentType, default: 0, options: choices(props.documentTypes, 'All documents') },
];
</script>

<template>
    <AdminLayout title="Documents & KYC">
        <p class="notice">Every uploaded paper is listed here. Pick <b>To check</b> to see what is waiting, press <b>View</b> to open the file, then <b>Verify</b> or <b>Reject</b>.</p>
        <Card :title="`Documents (${list.total})`">
            <FilterBar url="/admin/documents" :selects="selects" :q="search" :per-page="perPage" placeholder="Name, truck or document" />
            <Documents :documents="list.data" show-owner />
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
