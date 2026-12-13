<script setup>
import { Link } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Kpi from '../../Components/ui/Kpi.vue';
import Specs from '../../Components/ui/Specs.vue';
import Badge from '../../Components/ui/Badge.vue';
import DocumentList from '../../Components/driver/DocumentList.vue';
import Plate from '../../Components/driver/Plate.vue';
import { money } from '../../lib/format';

const props = defineProps({ driver: Object, vehicle: Object, documents: Array, stats: Object });
const valid = () => props.documents.every((d) => d.ok);
</script>

<template>
    <WorkspaceLayout title="Owner driver dashboard">
        <div class="db-kpis">
            <Kpi label="Vehicle Status" :value="vehicle?.status ?? 'No vehicle'" icon="truck" :tone="vehicle?.status === 'Approved' ? 'green' : 'yellow'" />
            <Kpi label="Documents" :value="valid() ? 'Valid' : 'Check'" icon="idCard" :tone="valid() ? 'green' : 'yellow'" />
            <Kpi label="Trips This Month" :value="stats.trips" icon="pin" href="/app/trips" />
            <Kpi label="Earnings this month" :value="money(stats.earnings)" icon="chart" href="/app/payments" />
        </div>
        <div class="db-grid">
            <Card title="My Profile">
                <Specs :rows="[['Name', driver.name], ['Driver ID', driver.id], ['Mobile Number', driver.mobile], ['Email Address', driver.email], ['Date of Birth', driver.dob], ['Gender', driver.gender], ['Preferred Language', driver.language], ['Emergency Contact', driver.emergency ?? '—'], ['Current Address', driver.address]]" />
                <Link class="wt-link" href="/onboarding">View registration status</Link>
            </Card>
            <Card title="Owner Driver Vehicle">
                <template #head><Badge v-if="vehicle" :tone="vehicle.status === 'Approved' ? 'green' : 'yellow'">{{ vehicle.status }}</Badge></template>
                <Plate v-if="vehicle" :vehicle="vehicle" mode="Editable owner vehicle" />
                <p v-else class="co-empty">No vehicle on record.</p>
            </Card>
            <Card title="Document Status"><DocumentList :documents="documents" /></Card>
        </div>
    </WorkspaceLayout>
</template>
