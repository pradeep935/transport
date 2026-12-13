<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Choice from '../../Components/public/Choice.vue';
import Icon from '../../Components/ui/Icon.vue';
import art from '../../Components/public/art';

defineProps({ categories: Array });
const benefits = [
    ['driver', 'Reach fleet owners & drivers', 'Get your products in front of verified transporters and owner drivers.'],
    ['truck', 'Leads in one place', 'Track enquiries, bookings and requests from a single dashboard.'],
    ['shield', 'Secure payments', 'Collect payments and manage invoices without the paperwork.'],
    ['handshake', 'Dedicated support', 'Our partner team helps you set up and grow on Wheeltrack.'],
];
const help = { title: 'Not sure which category fits your business?', text: "Talk to our partner team and we'll help you choose.", cta: 'Call Partner Team' };
</script>

<template>
    <PublicLayout title="Business Partner" back="/join" :help="help">
        <section class="selection-hero business-selection">
            <div class="card partner-card partner-card-open">
                <span class="icon-circle" v-html="art.handshakeFill" />
                <span><h1>Business Partner</h1><small>Choose a category to continue: OEM / parts, insurance, GPS or commercial vehicles.</small></span>
                <Link class="arrow-action collapse-action" href="/join" aria-label="Collapse and go back to registration types" v-html="art.chevronUp" />
            </div>
            <div class="grid cols-4 partner-options">
                <Choice v-for="c in categories" :key="c.slug" :title="c.title" :text="c.text" :icon="c.icon" :href="`/partners/${c.slug}`" />
            </div>
            <section class="partner-benefits" aria-labelledby="partner-benefits-title">
                <h2 id="partner-benefits-title">Why partner with Wheeltrack?</h2>
                <div class="benefit-grid">
                    <div v-for="[icon, title, text] in benefits" :key="title" class="benefit"><span class="benefit-icon"><Icon :name="icon" /></span><div><h3>{{ title }}</h3><p>{{ text }}</p></div></div>
                </div>
            </section>
        </section>
    </PublicLayout>
</template>
