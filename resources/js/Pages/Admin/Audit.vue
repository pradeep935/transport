<script setup>
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';
import FilterBar from '../../Components/admin/FilterBar.vue';
import { choices } from '../../lib/options';

const props = defineProps({ list: Object, search: String, table: String, admin: Number, perPage: Number, tables: Array, admins: Array });
const selects = [
    { param: 'admin', label: 'Who', value: props.admin, default: 0, options: choices(props.admins, 'Everyone') },
    { param: 'table', label: 'Record type', value: props.table, default: '', options: [['', 'All records'], ...props.tables.map((t) => [t, t])] },
];
</script>

<template>
    <AdminLayout title="Audit Log">
        <p class="notice">Everything staff did on Wheeltrack, newest first. Use <b>Who</b> and <b>Record type</b> to narrow it down, or search by the start of an action such as <b>account.</b> or <b>document.</b></p>
        <Card :title="`Admin activity (${list.total})`">
            <FilterBar url="/admin/audit" :selects="selects" :q="search" :per-page="perPage" placeholder="Action starts with…" />
            <DataTable v-slot="{ row }" :headers="['When', 'Who', 'Action', 'Account', 'Record', 'IP address']" :rows="list.data" empty="No activity matches these filters.">
                <td>{{ row.at }}</td>
                <td>{{ row.by || '—' }}</td>
                <td>{{ row.action }}</td>
                <td>{{ row.party || '—' }}</td>
                <td>{{ row.subject }}</td>
                <td>{{ row.ip }}</td>
            </DataTable>
            <Pager :list="list" />
        </Card>
    </AdminLayout>
</template>
