<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Kpi from '../../Components/ui/Kpi.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import AlertList from '../../Components/workspace/AlertList.vue';
import PostCard from '../../Components/workspace/PostCard.vue';
import { day, money } from '../../lib/format';

const props = defineProps({ loads: Array, availableCount: Number, idleVehicles: Number, availability: Array, posts: Array });
const ws = computed(() => usePage().props.ws);
const role = computed(() => ws.value.role);

const kpis = computed(() => {
    const count = (fn) => props.loads.filter(fn).length;
    const done = props.loads.filter((l) => l.status === 'delivered' && l.trip);
    const onTime = done.length ? `${Math.round((done.filter((l) => l.trip.deliveredOn <= l.eta).length * 100) / done.length)}%` : '—';
    const atRisk = count((l) => l.status === 'ontrip' && l.trip.delayed);
    const today = count((l) => l.trip?.deliveredOn === ws.value.today);
    const common = {
        active: { label: role.value === 'manufacturer' ? 'Active shipments' : 'Active trips', value: count((l) => l.status === 'ontrip'), icon: role.value === 'manufacturer' ? 'truck' : 'route', href: '/app/trips', tone: 'green' },
        risk: { label: role.value === 'manufacturer' ? 'At risk' : 'Trips at risk', value: atRisk, icon: 'pin', href: '/app/track?filter=Delayed', tone: 'red' },
        upcoming: { label: 'Upcoming pickup', value: count((l) => l.status === 'awarded'), icon: 'route', href: '/app/trips?tab=upcoming' },
    };

    if (role.value === 'manufacturer') {
        return [
            common.active,
            { label: 'Pending bids', value: props.loads.filter((l) => l.status === 'open').reduce((n, l) => n + l.pendingBids, 0), icon: 'box', href: '/app/loads?tab=bids', tone: 'yellow' },
            common.risk, common.upcoming,
            { label: 'Delivered today', value: today, icon: 'box', href: '/app/trips?tab=completed', tone: 'green' },
            { label: 'On-time delivery', value: onTime, icon: 'chart', href: '/app/analytics', tone: 'green' },
        ];
    }

    return [
        common.active,
        { label: 'Available / idle trucks', value: props.idleVehicles, icon: 'truck', href: '/app/fleet?tab=vehicles&filter=Idle' },
        { label: 'Pending bids', value: count((l) => l.status === 'open' && l.myBid?.status === 'pending'), icon: 'box', href: '/app/loads?tab=bids', tone: 'yellow' },
        common.risk, common.upcoming,
        { label: "Today's revenue", value: money(props.loads.filter((l) => l.trip?.deliveredOn === ws.value.today).reduce((n, l) => n + l.amount, 0)), icon: 'rupee', href: '/app/payments', tone: 'green' },
    ];
});
</script>

<template>
    <WorkspaceLayout :title="role === 'driver' ? 'Alerts & Feed' : `Welcome back, ${ws.person}`">
        <div class="op-cta">
            <Link v-if="role === 'manufacturer'" class="btn co-small" href="/app/create-load">+ Create Load</Link>
            <Link v-if="role === 'driver'" class="btn co-small" href="/app/loads">Find Loads</Link>
            <Link v-if="role !== 'manufacturer'" class="btn co-small" :class="{ ghost: role === 'driver' }" href="/app/post-truck">+ Available Post</Link>
            <Link class="btn co-small ghost" href="/app/community?compose=1">+ Create Post</Link>
        </div>
        <div v-if="role !== 'driver'" class="db-kpis op-kpis"><Kpi v-for="k in kpis" :key="k.label" v-bind="k" /></div>
        <div class="db-grid">
            <Card title="Needs attention">
                <template #head><Link href="/app/more?tab=notifications">View all →</Link></template>
                <AlertList :alerts="ws.alerts" />
            </Card>
            <Card v-if="role === 'manufacturer'" title="Trucks available">
                <DataTable v-slot="{ row }" :headers="['Vehicle', 'Posted by', 'From', 'To', 'Available from']" :rows="availability" empty="No trucks posted as available yet.">
                    <td>{{ row.vehicle }}</td><td>{{ row.by }}</td><td>{{ row.from }}</td><td>{{ row.to || 'Anywhere' }}</td><td>{{ day(row.date) }}</td>
                </DataTable>
            </Card>
            <Card title="Community / News feed">
                <template #head><Link href="/app/community">View all →</Link></template>
                <PostCard v-for="post in posts" :key="post.id" :post="post" />
                <p v-if="!posts.length" class="co-empty">No posts yet.</p>
            </Card>
        </div>
    </WorkspaceLayout>
</template>
