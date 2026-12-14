<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Icon from '../../Components/ui/Icon.vue';
import Badge from '../../Components/ui/Badge.vue';

const props = defineProps({ accounts: Object, trucks: Object, loads: Object, money: Object, trend: Array, waiting: Object, loadStatuses: Array, fleet: Array, latestAccounts: Array, latestLoads: Array, insights: Object, topCarriers: Array, topRoutes: Array });

const number = (n) => Number(n).toLocaleString('en-IN');
const rupees = (n) => {
    if (n >= 1e7) {
        return `₹${(n / 1e7).toFixed(2)} Cr`;
    }

    return n >= 1e5 ? `₹${(n / 1e5).toFixed(2)} L` : `₹${number(Math.round(n))}`;
};

const percent = (part, whole) => (whole ? Math.round((part / whole) * 100) : 0);

// "meter" is the share shown as a bar; each fact is [name, value, the list behind it].
const kpis = computed(() => [
    { label: 'Registered accounts', value: number(props.accounts.total), icon: 'users', tone: 'red', href: '/admin/accounts?status=0', meter: percent(props.accounts.approved, props.accounts.total), note: 'approved', facts: [['Approved', props.accounts.approved, '/admin/accounts?status=5'], ['This month', props.accounts.newThisMonth, '/admin/accounts?status=0&new=1'], ['Drivers', props.accounts.drivers, '/admin/drivers']] },
    { label: 'Trucks', value: number(props.trucks.total), icon: 'truck', tone: 'blue', href: '/admin/trucks', meter: percent(props.trucks.working, props.trucks.total), note: 'working now', facts: [['Available', props.trucks.available, '/admin/trucks?work=1'], ['On trip', props.trucks.onTrip, '/admin/trucks?work=2']] },
    { label: 'Loads', value: number(props.loads.total), icon: 'box', tone: 'yellow', href: '/admin/loads', meter: percent(props.loads.open, props.loads.total), note: 'open for bids', facts: [['Open', props.loads.open, '/admin/loads?status=2'], ['In trip', props.loads.inTrip, '/admin/loads?status=4'], ['Bids waiting', props.loads.pendingBids, '/admin/loads?bids=pending']] },
    { label: 'Freight value', value: rupees(props.money.agreed), icon: 'rupee', tone: 'green', href: '/admin/trips', meter: percent(props.money.received, props.money.agreed), note: 'received', facts: [['Received', rupees(props.money.received), '/admin/trips'], ['Due', rupees(props.money.due), '/admin/trips?state=due']] },
]);
const insightItems = computed(() => [
    ['Freight this month', rupees(props.insights.monthFreight), 'rupee', 'indigo'],
    ['Average freight per trip', rupees(props.insights.averageFreight), 'chart', 'teal'],
    ['Bids per load', props.insights.bidsPerLoad, 'handshake', 'violet'],
    ['On-time delivery', props.insights.onTime === null ? '—' : `${props.insights.onTime}%`, 'check', 'green'],
]);
const largestFreight = computed(() => Math.max(...props.trend.map((m) => m.freight), 1));
const largestCarrier = computed(() => Math.max(...props.topCarriers.map((c) => c.freight), 1));
const waiting = computed(() => [
    ['Registrations to review', props.waiting.accounts, 'idCard', '/admin/accounts'],
    ['Trucks to approve', props.waiting.vehicles, 'truck', '/admin/vehicles'],
    ['Reported posts', props.waiting.reports, 'chat', '/admin/reports'],
]);
const pending = computed(() => waiting.value.reduce((sum, [, count]) => sum + count, 0));

// The axis ends on a round number above the tallest column.
const top = computed(() => {
    const largest = Math.max(...props.trend.flatMap((m) => [m.posted, m.delivered]), 4);
    const step = 10 ** Math.floor(Math.log10(largest / 4));
    const tick = [1, 2, 2.5, 5, 10].map((f) => f * step).find((t) => t * 4 >= largest);

    return Math.ceil(tick) * 4;
});
const ticks = computed(() => [4, 3, 2, 1, 0].map((i) => (top.value / 4) * i));
const height = (n) => `${(n / top.value) * 100}%`;

const bars = (rows) => {
    const largest = Math.max(...rows.map(([, count]) => count), 1);

    return rows.filter(([, count]) => count > 0).map(([name, count, href]) => ({ name, count, href, width: `${(count / largest) * 100}%` }));
};
const breakdowns = computed(() => [
    ['Loads by status', bars(props.loadStatuses)],
    ['Fleet right now', bars(props.fleet)],
]);

// Status IDs: loads 2 open, 4 in trip, 5 delivered; accounts 2 pending, 5 approved.
const loadTone = (id) => ({ 2: 'yellow', 4: 'yellow', 5: 'green', 6: 'red', 7: 'red' })[id] ?? 'green';
const accountTone = (id) => ({ 5: 'green', 4: 'red', 6: 'red' })[id] ?? 'yellow';
</script>

<template>
    <AdminLayout title="Dashboard">
        <div class="ad-kpis">
            <div v-for="kpi in kpis" :key="kpi.label" class="ad-kpi" :class="kpi.tone">
                <Link class="ad-kpi-main" :href="kpi.href">
                    <i><Icon :name="kpi.icon" /></i>
                    <span><small>{{ kpi.label }}</small><strong data-no-translate>{{ kpi.value }}</strong></span>
                </Link>
                <div class="ad-meter">
                    <span><i :style="{ width: `${kpi.meter}%` }"></i></span>
                    <small><b data-no-translate>{{ kpi.meter }}%</b> <span>{{ kpi.note }}</span></small>
                </div>
                <div class="ad-facts">
                    <Link v-for="[name, value, href] in kpi.facts" :key="name" :href="href"><b data-no-translate>{{ value }}</b><span>{{ name }}</span></Link>
                </div>
            </div>
        </div>

        <ul class="ad-insights">
            <li v-for="[label, value, icon, tone] in insightItems" :key="label" :class="tone">
                <i><Icon :name="icon" /></i><span><small>{{ label }}</small><strong data-no-translate>{{ value }}</strong></span>
            </li>
        </ul>

        <div class="ad-row">
            <Card title="Loads posted and delivered">
                <template #head><span class="ad-legend"><span><i class="posted"></i>Posted</span><span><i class="delivered"></i>Delivered</span></span></template>
                <div class="ad-chart" role="group" :aria-label="trend.map((m) => `${m.month}: ${m.posted} posted, ${m.delivered} delivered`).join('. ')">
                    <div class="ad-axis"><span v-for="tick in ticks" :key="tick" data-no-translate>{{ tick }}</span></div>
                    <div class="ad-plot">
                        <div class="ad-grid"><i v-for="tick in ticks" :key="tick"></i></div>
                        <Link v-for="month in trend" :key="month.month" class="ad-month" :href="`/admin/loads?month=${month.key}`">
                            <div class="ad-columns">
                                <i class="posted" :style="{ height: height(month.posted) }"></i>
                                <i class="delivered" :style="{ height: height(month.delivered) }"></i>
                            </div>
                            <span data-no-translate>{{ month.month.split(' ')[0] }}</span>
                            <div class="ad-tip" data-no-translate><b>{{ month.month }}</b><span>Posted: {{ month.posted }}</span><span>Delivered: {{ month.delivered }}</span></div>
                        </Link>
                    </div>
                </div>
            </Card>
            <Card title="Needs your action">
                <template #head><Badge :tone="pending ? 'yellow' : 'green'">{{ pending ? `${pending} pending` : 'All clear' }}</Badge></template>
                <nav class="ad-todo">
                    <Link v-for="[label, count, icon, href] in waiting" :key="label" :href="href" :class="{ due: count > 0 }">
                        <i><Icon :name="icon" /></i><span>{{ label }}</span><strong data-no-translate>{{ count }}</strong>
                    </Link>
                </nav>
            </Card>
        </div>

        <div class="ad-row">
            <Card title="Freight value by month">
                <template #head><span class="ad-legend">Agreed on trips</span></template>
                <div class="ad-freight">
                    <div v-for="month in trend" :key="month.month" class="ad-freight-month" :title="`${month.month}: ₹${number(month.freight)}`">
                        <small data-no-translate>{{ rupees(month.freight) }}</small>
                        <span><i :style="{ height: `${(month.freight / largestFreight) * 100}%` }"></i></span>
                        <span data-no-translate>{{ month.month.split(' ')[0] }}</span>
                    </div>
                </div>
            </Card>
            <Card title="Top carriers">
                <ul v-if="topCarriers.length" class="ad-rank">
                    <li v-for="(carrier, index) in topCarriers" :key="carrier.id">
                        <Link :href="`/admin/accounts/${carrier.id}`">
                            <em data-no-translate>{{ index + 1 }}</em>
                            <span><b data-no-translate>{{ carrier.name }}</b><span class="ad-rank-bar"><i :style="{ width: `${(carrier.freight / largestCarrier) * 100}%` }"></i></span></span>
                            <span class="ad-rank-value"><b data-no-translate>{{ rupees(carrier.freight) }}</b><small><span data-no-translate>{{ carrier.trips }}</span> trips</small></span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="ad-empty">No trips yet.</p>
            </Card>
        </div>

        <div class="ad-row three">
            <Card v-for="[title, rows] in breakdowns" :key="title" :title="title">
                <ul v-if="rows.length" class="ad-bars">
                    <li v-for="row in rows" :key="row.name">
                        <Link :href="row.href"><span>{{ row.name }}</span><span><i :style="{ width: row.width }"></i></span><strong data-no-translate>{{ row.count }}</strong></Link>
                    </li>
                </ul>
                <p v-else class="ad-empty">Nothing yet.</p>
            </Card>
            <Card title="Busiest routes">
                <ul v-if="topRoutes.length" class="ad-routes">
                    <li v-for="route in topRoutes" :key="`${route.from}-${route.to}`">
                        <span data-no-translate>{{ route.from }} → {{ route.to }}</span><span><b data-no-translate>{{ route.loads }}</b> <span>loads</span></span>
                    </li>
                </ul>
                <p v-else class="ad-empty">No loads posted yet.</p>
            </Card>
        </div>

        <div class="ad-row">
            <Card title="Latest loads">
                <template #head><Link class="ad-more" href="/admin/loads">View all</Link></template>
                <div v-if="latestLoads.length" class="ad-table">
                    <table>
                        <thead><tr><th>Load</th><th>Route</th><th class="num">Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            <tr v-for="load in latestLoads" :key="load.id">
                                <td><Link :href="`/admin/loads/${load.id}`"><b data-no-translate>{{ load.code }}</b></Link><small data-no-translate>{{ load.by }}</small></td>
                                <td><span data-no-translate>{{ load.from }} → {{ load.to }}</span><small data-no-translate>{{ load.date }}</small></td>
                                <td class="num" data-no-translate>₹{{ number(load.amount) }}</td>
                                <td><Badge :tone="loadTone(load.statusId)">{{ load.status }}</Badge></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="ad-empty">No loads posted yet.</p>
            </Card>
            <Card title="New registrations">
                <template #head><Link class="ad-more" href="/admin/accounts">View all</Link></template>
                <ul v-if="latestAccounts.length" class="ad-people">
                    <li v-for="account in latestAccounts" :key="account.id">
                        <Link :href="`/admin/accounts/${account.id}`">
                            <span class="db-avatar" data-no-translate>{{ account.name[0] }}</span>
                            <span><b data-no-translate>{{ account.name }}</b><small>{{ account.type }}</small></span>
                            <Badge :tone="accountTone(account.statusId)">{{ account.status }}</Badge>
                        </Link>
                    </li>
                </ul>
                <p v-else class="ad-empty">No registrations yet.</p>
            </Card>
        </div>
    </AdminLayout>
</template>
