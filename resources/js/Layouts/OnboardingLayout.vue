<script setup>
import LangSwitch from '../Components/LangSwitch.vue';
import CallLink from '../Components/public/CallLink.vue';
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Logo from '../Components/Logo.vue';
import Icon from '../Components/ui/Icon.vue';

const props = defineProps({ step: String, meta: Object, side: Object, back: String });

const flash = computed(() => usePage().props.flash.status);
const current = computed(() => Math.max(0, props.side.steps.findIndex((s) => s.key === props.step)));
const total = computed(() => props.side.steps.length);
const wsClass = computed(() => (props.step === 'status' ? 'ws-request-status' : `ws-${props.step}`));
</script>

<template>
    <Head :title="meta.title" />
    <main class="shell ws-shell">
        <header class="ws-header">
            <Logo size="md" />
            <div class="ws-header-actions">
                <CallLink />
                <LangSwitch />
                <button type="button" class="ws-logout" @click="router.post('/logout')"><Icon name="logout" /><span>Logout</span></button>
            </div>
        </header>
        <section class="page ws-page">
            <div class="ws" :class="wsClass">
                <aside class="ws-side" aria-label="Registration progress">
                    <div class="ws-side-inner">
                    <p class="ws-kicker"><Icon name="person" /><span>{{ side.kicker }}</span></p>
                    <h2 class="ws-heading">{{ side.heading[0] }}<br><span class="brand-red">{{ side.heading[1] }}</span></h2>
                    <p class="ws-status"><span class="ws-status-dot" aria-hidden="true"></span><span><strong>Step {{ current + 1 }} of {{ total }}</strong><small>{{ side.steps[current].sub }}</small></span></p>
                    <ol class="ws-steps">
                        <li v-for="(item, i) in side.steps" :key="i" class="ws-step" :class="[item.key === step ? 'active' : item.state, { 'is-link': item.href && item.key !== step }]" :aria-current="item.key === step ? 'step' : undefined">
                            <span class="ws-dot"><Icon v-if="item.state === 'done' && item.key !== step" name="check" /><template v-else>{{ String(i + 1).padStart(2, '0') }}</template></span>
                            <span class="ws-step-text"><strong>{{ item.label }}</strong><small>{{ item.sub }}</small></span>
                            <Link v-if="item.href && item.key !== step" class="ws-step-hit" :href="item.href" :aria-label="`Go to ${item.label}`" />
                        </li>
                    </ol>
                    <div class="ws-compact" aria-hidden="true"><span>Step {{ current + 1 }} of {{ total }} · {{ side.steps[current].label }}</span><span class="ws-bar"><span :style="{ width: `${((current + 1) / total) * 100}%` }"></span></span></div>
                    </div>
                </aside>
                <section class="ws-main">
                    <div class="ws-content">
                        <Link v-if="back" class="ws-back" :href="back"><Icon name="back" /><span>Back</span></Link>
                        <p class="ws-count">Step {{ String(current + 1).padStart(2, '0') }} / {{ String(total).padStart(2, '0') }}</p>
                        <div class="ws-title"><span class="ws-title-icon"><Icon :name="meta.icon" /></span><div><h1>{{ meta.title }}</h1><p>{{ meta.note }}</p></div></div>
                        <p v-if="flash" class="wt-status" role="status">{{ flash }}</p>
                        <p v-if="side.later" class="pd-lead">
                            You can also fill this later from your Dashboard.
                            <Link class="ws-link" href="/onboarding/dashboard" method="post" as="button" type="button">Go to Dashboard</Link>
                        </p>
                        <slot />
                    </div>
                </section>
            </div>
        </section>
    </main>
</template>
