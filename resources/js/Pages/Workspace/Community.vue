<script setup>
import { computed, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import Card from '../../Components/ui/Card.vue';
import OpField from '../../Components/ui/OpField.vue';
import PostCard from '../../Components/workspace/PostCard.vue';
import { query } from '../../lib/actions';

const props = defineProps({ posts: Array, types: Array, incidents: Array });
const incident = computed(() => props.posts.find((p) => p.incident));
const form = useForm({ post_type_id: 1, incident_type_id: '', place: '', body: '', media: null });
const text = ref(null);
const submit = (event) => form.transform((d) => ({ ...d, incident_type_id: d.incident_type_id || null })).post('/app/posts', { preserveScroll: true, forceFormData: true, onSuccess: () => { form.reset(); event.target.reset(); } });
onMounted(() => query('compose') && text.value.focus());
</script>

<template>
    <WorkspaceLayout title="Community">
        <p class="subtle">Logistics-focused network for Drivers, Transporters and Manufacturers. Posts are ranked by route/location, verified users and recency.</p>
        <div class="db-grid">
            <Card title="Feed">
                <PostCard v-for="post in posts" :key="post.id" :post="post" />
                <p v-if="!posts.length">No posts.</p>
            </Card>
            <div class="op-stack">
                <Card title="⚠️ Road incident">
                    <PostCard v-if="incident" :key="incident.id" :post="incident" />
                    <p v-else class="co-empty">No incidents.</p>
                </Card>
                <Card title="Share an update">
                    <form class="op-form" @submit.prevent="submit">
                        <h3>Create Post</h3>
                        <div class="op-grid">
                            <OpField v-model="form.post_type_id" label="Post type" :options="types" required />
                            <OpField v-model="form.incident_type_id" label="Incident (road updates)" :options="incidents" :disabled="form.post_type_id !== 1" />
                        </div>
                        <label class="op-field"><span>What would you like to share?</span><textarea ref="text" v-model="form.body" rows="3" required maxlength="2000" placeholder="Write your update..."></textarea></label>
                        <div class="op-grid">
                            <OpField v-model="form.place" label="📍 Add location" placeholder="NH48 · Jaipur" />
                            <OpField label="📷 Photo · 🎥 Video · 📎 Document" :error="form.errors.media"><input type="file" accept=".jpg,.jpeg,.png,.pdf,.mp4" @change="form.media = $event.target.files[0]"></OpField>
                        </div>
                        <button class="btn co-small" :disabled="form.processing">Post</button>
                    </form>
                </Card>
            </div>
        </div>
    </WorkspaceLayout>
</template>
