<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '../Layouts/WorkspaceLayout.vue';
import Card from '../Components/ui/Card.vue';
import Badge from '../Components/ui/Badge.vue';
import Icon from '../Components/ui/Icon.vue';

const props = defineProps({ documents: Array, useRegistration: Boolean, today: String });
const page = usePage();
const inWorkspace = computed(() => Boolean(page.props.ws));
const needsAction = (doc) => doc.expired || doc.status === 'Rejected';
const tone = (doc) => (needsAction(doc) ? 'red' : doc.status === 'Verified' ? 'green' : 'yellow');

const action = computed(() => props.documents.filter(needsAction));
const stats = computed(() => {
    const verified = props.documents.filter((doc) => tone(doc) === 'green').length;

    return [['Verified', verified, 'green', 'check'], ['Under review', props.documents.length - verified - action.value.length, 'yellow', 'shield'], ['Send again', action.value.length, 'red', 'upload']];
});

// Papers that need something from the driver come first, then the person's, then each truck's.
const groups = computed(() => {
    const rest = props.documents.filter((doc) => !needsAction(doc));
    const trucks = [...new Set(rest.map((doc) => doc.owner).filter(Boolean))];

    return [
        { key: 'action', title: 'Needs your action', items: action.value },
        { key: 'person', title: 'Driver documents', items: rest.filter((doc) => !doc.owner) },
        ...trucks.map((truck) => ({ key: truck, title: 'Truck', truck, items: rest.filter((doc) => doc.owner === truck) })),
    ].filter((group) => group.items.length);
});

// What was picked for each document, keyed by its ID.
const picked = reactive({});
const pick = (id, key, value) => (picked[id] = { ...picked[id], [key]: value });
function send(id) {
    router.post(`/my-documents/${id}`, picked[id], { preserveScroll: true, onSuccess: () => delete picked[id] });
}
</script>

<template>
    <component :is="inWorkspace ? WorkspaceLayout : 'main'" v-bind="inWorkspace ? { title: 'My Documents' } : { class: 'wt-account' }">
        <template v-if="!inWorkspace">
            <Head title="My Documents" />
            <Link class="wt-link" href="/dashboard">Back to dashboard</Link>
            <p v-if="page.props.flash.status" class="wt-status" role="status">{{ page.props.flash.status }}</p>
            <p v-if="Object.keys(page.props.errors).length" class="form-alert" role="alert">{{ Object.values(page.props.errors).join(' ') }}</p>
        </template>

        <div class="my-docs">
            <p v-if="useRegistration" class="notice">Change your registration details to send these again. <Link class="wt-link" href="/onboarding">Open registration</Link></p>

            <p v-if="!documents.length" class="co-empty">No documents yet.</p>
            <ul v-else class="my-stats">
                <li v-for="[label, count, colour, icon] in stats" :key="label" :class="colour">
                    <span><Icon :name="icon" /></span>
                    <strong>{{ count }}</strong>
                    <small>{{ label }}</small>
                </li>
            </ul>

            <Card v-for="group in groups" :key="group.key" :title="group.title">
                <template v-if="group.truck" #head><span class="my-plate" data-no-translate>{{ group.truck }}</span></template>
                <ul class="my-grid">
                    <li v-for="doc in group.items" :key="doc.id" class="my-doc" :class="tone(doc)">
                        <div class="my-doc-head">
                            <span class="my-doc-icon"><Icon name="idCard" /></span>
                            <span class="my-doc-name">
                                <strong>{{ doc.type }}</strong>
                                <small v-if="doc.validUpto"><span>Valid upto</span> <span data-no-translate>{{ doc.validUpto }}</span></small>
                                <small v-if="needsAction(doc) && doc.owner" data-no-translate>{{ doc.owner }}</small>
                            </span>
                            <Badge :tone="tone(doc)">{{ doc.expired ? 'Expired' : doc.status }}</Badge>
                        </div>
                        <p v-if="doc.status === 'Rejected' && doc.reason" class="my-reason">{{ doc.reason }}</p>
                        <form v-if="doc.canSend" class="my-send" @submit.prevent="send(doc.id)">
                            <label class="my-drop">
                                <Icon name="upload" />
                                <span v-if="picked[doc.id]?.file" data-no-translate>{{ picked[doc.id].file.name }}</span>
                                <span v-else>Choose file</span>
                                <small>JPG, PNG or PDF, up to 5 MB.</small>
                                <input type="file" accept=".jpg,.jpeg,.png,.pdf" required @change="pick(doc.id, 'file', $event.target.files[0])">
                            </label>
                            <label v-if="doc.hasExpiry" class="my-date"><span>New valid upto date</span><input type="date" :min="today" :required="doc.expired" @input="pick(doc.id, 'valid_upto', $event.target.value)"></label>
                            <button type="submit" class="btn co-small" :disabled="!picked[doc.id]?.file">Send again</button>
                        </form>
                    </li>
                </ul>
            </Card>
        </div>
    </component>
</template>
