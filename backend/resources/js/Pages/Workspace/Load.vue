<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Specs from '../../Components/ui/Specs.vue';
import Badge from '../../Components/ui/Badge.vue';
import OpField from '../../Components/ui/OpField.vue';
import DataTable from '../../Components/ui/DataTable.vue';
import StatusBadge from '../../Components/workspace/StatusBadge.vue';
import { day, km, money } from '../../lib/format';
import { send } from '../../lib/actions';

// One load: the poster sees every bid, a carrier sees the form to place their own.
const props = defineProps({ load: Object });
const bid = computed(() => (props.load.myBid?.status === 'pending' ? props.load.myBid : null));

const own = useForm({ mode: 'own', amount: '', advance: '' });
const place = () => own.transform((d) => ({ ...d, advance: d.advance === '' ? null : d.advance })).post(`/app/loads/${props.load.id}/bid`, { preserveScroll: true });

const sort = ref('low');
const sorters = { low: (a, b) => a.amount - b.amount, high: (a, b) => b.amount - a.amount, ontime: (a, b) => (b.onTime ?? -1) - (a.onTime ?? -1) };
const bids = computed(() => [...props.load.bids].sort(sorters[sort.value]));
</script>

<template>
    <WorkspaceLayout :title="load.mine ? 'Load & Bids' : 'Bid & Deliver'">
        <Link class="btn co-small ghost" href="/app/loads">← Back to loads</Link>
        <div :class="{ 'db-grid': !load.mine }">
            <Card :title="`${load.from} → ${load.to}`">
                <template #head><StatusBadge :load="load" /></template>
                <Specs :rows="[['Load ID', load.code], ['Posted by', load.maker], ['Load type', load.type], ['Material', load.material], ['Payload capacity', `${load.payload} tons`], ['Vehicle / Body', `${load.vehicle} · ${load.body}`], ['Pickup city', load.from], ['Drop city', load.to], ['Pickup date', day(load.date)], ['Estimated delivery', day(load.eta)], ['Total distance (auto)', km(load)], ['Offered price', `${money(load.amount)} (advance ${money(load.advance)})`]]" />
                <p><small>Posted at {{ load.postedAt }} · {{ load.bidCount }} bid(s) so far</small></p>
            </Card>

            <Card v-if="!load.mine" title="Your bid">
                <template v-if="load.status === 'open' && load.myBid?.status !== 'rejected'">
                    <p v-if="bid" class="notice">Your bid: <strong>{{ money(bid.amount) }}</strong> (advance {{ money(bid.advance) }}) · waiting for the manufacturer.</p>
                    <button v-else type="button" class="btn full" @click="send(`/app/loads/${load.id}/bid`, { mode: 'offered' })">BID &amp; DELIVER at {{ money(load.amount) }}</button>
                    <h3>Offer more <small>(only once)</small></h3>
                    <div class="op-row">
                        <button v-for="extra in [1000, 2000]" :key="extra" type="button" class="btn co-small ghost" :disabled="bid?.raised" @click="send(`/app/loads/${load.id}/bid`, { mode: 'more', extra })">+ {{ money(extra) }} → {{ money(load.amount + extra) }}</button>
                    </div>
                    <h3>Or send your own bid</h3>
                    <form class="op-form" @submit.prevent="place">
                        <div class="op-grid">
                            <OpField v-model="own.amount" label="Total amount (₹)" type="number" required min="1000" step="500" :error="own.errors.amount" />
                            <OpField v-model="own.advance" label="Advance amount (₹) – leave blank if negotiable" type="number" min="0" step="500" :error="own.errors.advance" />
                        </div>
                        <button class="btn co-small" :disabled="own.processing">{{ bid ? 'Update Bid' : 'Send Bid' }}</button>
                    </form>
                </template>
                <template v-else>
                    <p class="co-empty">{{ load.myBid?.status === 'rejected' ? 'Your bid was not accepted.' : 'Bidding is closed for this load.' }}</p>
                    <Link class="btn co-small" href="/app/loads?tab=won">Open my loads</Link>
                </template>
            </Card>
        </div>

        <Card v-if="load.mine" title="All bids">
            <template #head>
                <label class="op-role"><span>Sort</span><select v-model="sort"><option value="low">Price low → high</option><option value="high">Price high → low</option><option value="ontime">On-time delivery %</option></select></label>
            </template>
            <p v-if="load.status === 'open'" class="op-row">
                <strong>Offer more (only once):</strong>
                <button v-for="extra in [1000, 2000]" :key="extra" type="button" class="btn co-small ghost" :disabled="load.raised" @click="send(`/app/loads/${load.id}/raise`, { extra })">+ {{ money(extra) }}</button>
            </p>
            <DataTable v-slot="{ row, index }" :headers="['#', 'Bidder', 'Amount', 'Advance', 'On time', 'Accept / Reject']" :rows="bids" empty="No bids yet. Transporters and drivers will see this load in Available Loads.">
                <td>{{ index + 1 }}</td>
                <td><strong>{{ row.by }}</strong><br><small>{{ row.role }}</small></td>
                <td>{{ money(row.amount) }}</td>
                <td>{{ money(row.advance) }}</td>
                <td>{{ row.onTime === null ? 'New' : `${row.onTime}%` }}</td>
                <td>
                    <template v-if="row.status === 'pending' && load.status === 'open'">
                        <button type="button" class="btn co-small" @click="send(`/app/loads/${load.id}/bids/${row.id}/accept`)">Accept</button>
                        <button type="button" class="btn co-small ghost" @click="send(`/app/loads/${load.id}/bids/${row.id}/reject`)">Reject</button>
                    </template>
                    <Badge v-else :tone="row.status === 'accepted' ? 'green' : 'red'">{{ row.status === 'accepted' ? 'Accepted' : 'Rejected' }}</Badge>
                </td>
            </DataTable>
        </Card>
    </WorkspaceLayout>
</template>
