<script setup>
import { computed, onMounted, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import WorkspaceLayout from '../../Layouts/WorkspaceLayout.vue';
import OpField from '../../Components/ui/OpField.vue';
import PostCard from '../../Components/workspace/PostCard.vue';
import { query } from '../../lib/actions';

const props = defineProps({ posts: Array, types: Array, incidents: Array, limit: Number, typeId: Number, hasMore: Boolean });
const recentIncidents = computed(() => props.posts.filter((p) => p.incident).slice(0, 5));
const form = useForm({ post_type_id: 1, incident_type_id: '', place: '', body: '', media: null });
const text = ref(null);
const open = ref(false);
const submit = (event) => form.transform((d) => ({ ...d, incident_type_id: d.incident_type_id || null })).post('/app/posts', { preserveScroll: true, forceFormData: true, onSuccess: () => { form.reset(); event.target.reset(); open.value = false; } });
const show = (type, limit = 20) => router.get('/app/community', { type: type || undefined, limit: limit > 20 ? limit : undefined }, { preserveScroll: true, preserveState: true });
const jump = (id) => document.getElementById(`post-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
onMounted(() => { if (query('compose')) { open.value = true; setTimeout(() => text.value?.focus(), 0); } });
</script>

<template>
    <WorkspaceLayout title="Community">
        <div class="ig-feed">
            <p class="subtle">Road updates, loads and news from drivers, transporters and manufacturers. Posts on your routes and from verified users come first.</p>

            <section v-if="recentIncidents.length" class="ig-stories" aria-label="Road incidents">
                <button v-for="p in recentIncidents" :key="p.id" type="button" class="ig-story" @click="jump(p.id)">
                    <span class="ig-story-ring">⚠️</span>
                    <small>{{ p.incident }}</small>
                    <small class="ig-story-place">{{ p.place || p.ago }}</small>
                </button>
            </section>

            <section class="ig-compose">
                <button v-if="!open" type="button" class="ig-compose-bar" @click="open = true; $nextTick(() => text?.focus())">📝 Share a road update, load or news…</button>
                <form v-show="open" class="op-form" @submit.prevent="submit">
                    <textarea ref="text" v-model="form.body" rows="3" required maxlength="2000" placeholder="What's happening on the road?" aria-label="Post"></textarea>
                    <div class="op-grid">
                        <OpField v-model="form.post_type_id" label="Post type" :options="types" required />
                        <OpField v-model="form.incident_type_id" label="Incident (road updates)" :options="incidents" :disabled="form.post_type_id !== 1" />
                    </div>
                    <div class="op-grid">
                        <OpField v-model="form.place" label="📍 Location" placeholder="NH48 · Jaipur" />
                        <OpField label="📷 Photo · 🎥 Video · 📎 Document" :error="form.errors.media"><input type="file" accept=".jpg,.jpeg,.png,.pdf,.mp4" @change="form.media = $event.target.files[0]"></OpField>
                    </div>
                    <div class="ig-compose-actions">
                        <button type="button" class="btn co-small ghost" @click="open = false">Cancel</button>
                        <button class="btn co-small" :disabled="form.processing">Share</button>
                    </div>
                </form>
            </section>

            <nav class="ig-chips" aria-label="Filter posts">
                <button type="button" :class="{ on: !typeId }" @click="show(0)">All</button>
                <button v-for="t in types" :key="t.id" type="button" :class="{ on: typeId === t.id }" @click="show(t.id)">{{ t.name }}</button>
            </nav>

            <PostCard v-for="post in posts" :key="post.id" :post="post" />
            <p v-if="!posts.length" class="co-empty">{{ typeId ? 'No posts of this type yet.' : 'No posts yet. Be the first to share an update.' }}</p>
            <button v-if="hasMore" type="button" class="btn ghost ig-more" @click="show(typeId, limit + 20)">Load more posts</button>
        </div>
    </WorkspaceLayout>
</template>

<style scoped>
.ig-feed { max-width: 560px; margin: 0 auto; }
.ig-stories { display: flex; gap: 14px; overflow-x: auto; padding: 4px 2px 14px; }
.ig-story { background: none; border: 0; display: grid; justify-items: center; gap: 2px; width: 78px; flex: none; cursor: pointer; text-align: center; }
.ig-story-ring { width: 62px; height: 62px; border-radius: 50%; display: grid; place-items: center; font-size: 24px; background: #fff; border: 3px solid transparent; background-clip: padding-box; outline: 3px solid #e0261f; outline-offset: 0; }
.ig-story small { font-size: 11px; line-height: 1.2; max-width: 78px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ig-story-place { color: #6b7685; }
.ig-chips { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 14px; }
.ig-chips button { flex: none; border: 1px solid #d8dee8; background: #fff; border-radius: 999px; padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; }
.ig-chips button.on { background: #1b2430; border-color: #1b2430; color: #fff; }
.ig-more { display: block; margin: 0 auto 24px; }
.ig-compose { background: #fff; border: 1px solid #e6e9ef; border-radius: 12px; padding: 12px; margin-bottom: 20px; }
.ig-compose-bar { width: 100%; text-align: left; background: #f4f6f9; border: 0; border-radius: 999px; padding: 12px 16px; color: #6b7685; font-size: 14px; cursor: pointer; }
.ig-compose textarea { width: 100%; border: 1px solid #d8dee8; border-radius: 10px; padding: 10px 12px; font: inherit; }
.ig-compose-actions { display: flex; justify-content: flex-end; gap: 8px; }
</style>
