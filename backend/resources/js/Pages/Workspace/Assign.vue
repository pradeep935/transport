<script setup>
import { computed } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import Specs from '../../Components/ui/Specs.vue';
import Badge from '../../Components/ui/Badge.vue';
import OpField from '../../Components/ui/OpField.vue';
import { km, money } from '../../lib/format';
import { send } from '../../lib/actions';

const props = defineProps({ load: Object, step: Number, steps: Array, vehicles: Array, drivers: Array });
const trip = computed(() => props.load.trip);
const url = (action) => `/app/trips/${trip.value.id}/${action}`;

const vehicle = useForm({ vehicle: '' });
const driver = useForm({ driver: '' });
const consent = useForm({ confirm: false });
const otp = useForm({ otp: '' });
const eway = useForm({ eway: '', document: null });
const post = (form, action) => form.post(url(action), { preserveScroll: true, forceFormData: action === 'eway', onSuccess: () => form.reset() });
</script>

<template>
    <WorkspaceLayout title="Start Assignment">
        <template v-if="!step">
            <p class="co-empty">This trip has already started.</p>
            <Link class="btn co-small" :href="`/app/track?q=${load.code}`">Track</Link>
        </template>
        <template v-else>
            <ol class="op-steps">
                <li v-for="(name, i) in steps" :key="name" :class="{ done: i + 1 < step, active: i + 1 === step }"><b>{{ i + 1 < step ? '✓' : i + 1 }}</b>{{ name }}</li>
            </ol>
            <div class="db-grid">
                <Card :title="`Step ${step}: ${steps[step - 1]}`">
                    <form v-if="step === 1" class="op-form" @submit.prevent="post(vehicle, 'vehicle')">
                        <OpField label="Search / select vehicle number">
                            <input v-model="vehicle.vehicle" list="op-vehicles" required placeholder="Type or pick a vehicle">
                            <datalist id="op-vehicles"><option v-for="v in vehicles" :key="v.no" :value="v.no">{{ v.type }} · {{ v.payload }}</option></datalist>
                        </OpField>
                        <p><small>Free vehicles: {{ vehicles.map((v) => v.no).join(', ') || 'none' }}</small></p>
                        <button class="btn co-small" :disabled="vehicle.processing">Confirm Vehicle</button>
                    </form>

                    <form v-else-if="step === 2" class="op-form" @submit.prevent="post(driver, 'driver')">
                        <OpField v-model="driver.driver" label="Search / select driver" :options="drivers" required />
                        <button class="btn co-small" :disabled="driver.processing">Confirm Driver</button>
                    </form>

                    <form v-else-if="step === 3" class="op-form" @submit.prevent="post(consent, 'consent')">
                        <label class="check-row"><input v-model="consent.confirm" type="checkbox" required><span>I confirm that the RC, insurance, PUC, fitness/permit and driving licence are valid for this trip.</span></label>
                        <button class="btn co-small" :disabled="consent.processing">Accept &amp; Continue</button>
                    </form>

                    <form v-else-if="step === 4" class="op-form" @submit.prevent="post(otp, 'otp')">
                        <p>The trip OTP goes to the driver's mobile {{ trip.driverPhone }}.</p>
                        <button type="button" class="btn co-small ghost" @click="send(url('otp/send'))">Send OTP</button>
                        <OpField v-model="otp.otp" label="Trip OTP" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" />
                        <button class="btn co-small" :disabled="otp.processing">Verify OTP</button>
                    </form>

                    <template v-else-if="step === 5">
                        <p>Advance due from {{ load.maker }}: <strong>{{ money(load.advance || 0) }}</strong></p>
                        <button type="button" class="btn co-small" @click="send(url('advance'))">{{ load.advance ? 'Mark advance received' : 'No advance · Continue' }}</button>
                    </template>

                    <form v-else-if="step === 6" class="op-form" @submit.prevent="post(eway, 'eway')">
                        <OpField v-model="eway.eway" label="E-way bill number" required maxlength="30" placeholder="EWB-XXXXXXXXXXXX" />
                        <OpField label="Invoice / e-way document"><input type="file" accept=".jpg,.jpeg,.png,.pdf" @change="eway.document = $event.target.files[0]"></OpField>
                        <button class="btn co-small" :disabled="eway.processing">Save Documents</button>
                    </form>

                    <template v-else>
                        <p>Trip is confirmed. Details are shared with the driver, transporter and manufacturer.</p>
                        <button type="button" class="btn co-small" @click="router.post(url('start'))">Start Trip</button>
                    </template>
                </Card>
                <Card title="Assignment summary">
                    <Specs :rows="[['Load', load.code], ['Route', `${load.from} → ${load.to}`], ['Distance', km(load)], ['Amount', money(load.amount)], ['Vehicle', trip.vehicleNo || '—'], ['Driver', trip.driver || '—'], ['Advance', money(load.advance)], ['E-way bill', trip.eway || '—']]">
                        <template v-if="trip.advanceDone" #Advance><Badge tone="green">Received</Badge></template>
                    </Specs>
                </Card>
            </div>
        </template>
    </WorkspaceLayout>
</template>
