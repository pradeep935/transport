<script setup>
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import Pager from '../../Components/ui/Pager.vue';

defineProps({ list: Object });
</script>

<template>
    <AdminLayout title="Audit Log">
        <Card title="Admin activity">
            <DataTable v-slot="{ row }" :headers="['When', 'Who', 'Action', 'Account', 'Record', 'IP address']" :rows="list.data" empty="Nothing recorded yet.">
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
