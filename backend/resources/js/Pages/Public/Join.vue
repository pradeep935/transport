<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Choice from '../../Components/public/Choice.vue';
import art from '../../Components/public/art';
</script>

<template>
    <PublicLayout title="Registration Type" back="/">
        <section class="selection-hero">
            <div class="title-row"><h1>Registration Type</h1><p class="subtle">Choose the profile that matches your role.</p></div>
            <div class="profile-grid">
                <Choice title="Driver" text="Find nearby loads, bid your price, track trips, SOS, feed and payments." icon="driverFill" href="/register?type=1" />
                <Choice title="Transporter / Shipper" text="Post loads, compare driver bids, track route and manage invoices." icon="boxFill" href="/register?type=2" />
                <Choice title="Manufacturer" text="Post offers, buy or sell old vehicles, message drivers and manage deals." icon="factoryFill" href="/register?type=3" />
            </div>
            <Link class="card partner-card" href="/partners">
                <span class="icon-circle" v-html="art.handshakeFill" />
                <span><strong>Business Partner</strong><small>OEM / parts, insurance, GPS and commercial vehicle partners.</small></span>
                <span class="arrow-action" aria-hidden="true">→</span>
            </Link>
        </section>
    </PublicLayout>
</template>
