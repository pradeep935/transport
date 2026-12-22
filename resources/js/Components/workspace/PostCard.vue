<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '../ui/Modal.vue';
import { send } from '../../lib/actions';

const props = defineProps({ post: Object });
const modal = ref('');
const showAll = ref(false);
const comment = useForm({ body: '' });
const addComment = () => comment.post(`/app/posts/${props.post.id}/comments`, { preserveScroll: true, preserveState: true, onSuccess: () => { comment.reset(); showAll.value = true; } });
const copied = ref(false);
const link = () => `${window.location.origin}/app/community#post-${props.post.id}`;

const initials = computed(() => props.post.user.split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase());
const subtitle = computed(() => [props.post.place, props.post.ago].filter(Boolean).join(' · '));
const shownComments = computed(() => (showAll.value ? props.post.comments : props.post.comments.slice(-2)));
const banner = computed(() => (props.post.incident ? 'incident' : 'plain'));

async function share() {
    copied.value = await (navigator.clipboard?.writeText(link()).then(() => true, () => false) ?? false);
    modal.value = 'share';
}

function remove() {
    modal.value = '';
    send(`/app/posts/${props.post.id}/delete`);
}

function report() {
    modal.value = '';
    send(`/app/posts/${props.post.id}/report`);
}
</script>

<template>
    <article :id="`post-${post.id}`" class="ig-post">
        <header class="ig-head">
            <span class="ig-avatar" :class="{ verified: post.verified }"><span>{{ initials }}</span></span>
            <div class="ig-who">
                <strong data-no-translate>{{ post.user }}<svg v-if="post.verified" class="ig-tick" viewBox="0 0 24 24" aria-label="Verified"><path d="M12 2l2.4 2 3.1-.3 1 3 2.7 1.6-.9 3 .9 3-2.7 1.6-1 3-3.1-.3-2.4 2-2.4-2-3.1.3-1-3L2.8 15l.9-3-.9-3 2.7-1.6 1-3 3.1.3z" fill="#1d9bf0"/><path d="M8.5 12.2l2.5 2.5 4.5-5" fill="none" stroke="#fff" stroke-width="2"/></svg></strong>
                <small>{{ post.role }}<template v-if="subtitle"> · {{ subtitle }}</template></small>
            </div>
            <button type="button" class="ig-more" aria-label="More" @click="modal = 'report'">⋯</button>
        </header>

        <img v-if="post.media?.kind === 'image'" class="ig-media" :src="post.media.url" :alt="post.text" loading="lazy">
        <video v-else-if="post.media?.kind === 'video'" class="ig-media" :src="post.media.url" controls preload="metadata"></video>
        <div v-else class="ig-tile" :class="banner">
            <span class="ig-tile-type">{{ post.incident ? `⚠️ ${post.incident}` : post.type }}</span>
            <p class="ig-tile-text">{{ post.text }}</p>
            <span v-if="post.place" class="ig-tile-place">📍 {{ post.place }}</span>
        </div>
        <a v-if="post.media?.kind === 'file'" class="ig-file" :href="post.media.url" target="_blank" rel="noopener">📎 {{ post.media.name }}</a>

        <div class="ig-actions">
            <button type="button" class="ig-btn" :class="{ on: post.liked }" :aria-pressed="post.liked" aria-label="Like" @click="send(`/app/posts/${post.id}/like`)">
                <svg viewBox="0 0 24 24" :fill="post.liked ? '#ed4956' : 'none'" :stroke="post.liked ? '#ed4956' : 'currentColor'" stroke-width="2"><path d="M12 21s-7.5-4.6-9.5-9.2C1.2 8.6 3 5.5 6.2 5.5c1.9 0 3.2 1 3.8 2.1.6-1.1 1.9-2.1 3.8-2.1 3.2 0 5 3.1 3.7 6.3C19.5 16.4 12 21 12 21z"/></svg>
            </button>
            <button type="button" class="ig-btn" aria-label="Comment" @click="showAll = true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-5.4A8 8 0 1 1 21 12z"/></svg></button>
            <button type="button" class="ig-btn" aria-label="Share" @click="share"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 3L11 13M22 3l-7 19-4-9-9-4z"/></svg></button>
        </div>

        <p class="ig-likes">{{ post.likes }} {{ post.likes === 1 ? 'like' : 'likes' }}</p>
        <p v-if="post.incident || post.media?.kind === 'image' || post.media?.kind === 'video'" class="ig-type">{{ post.incident ? `⚠️ ${post.type} · ${post.incident}` : post.type }}</p>
        <p class="ig-caption"><strong data-no-translate>{{ post.user }}</strong> {{ post.text }}</p>

        <button v-if="post.comments.length > 2 && !showAll" type="button" class="ig-link" @click="showAll = true">View all {{ post.comments.length }} comments</button>
        <p v-for="(c, i) in shownComments" :key="i" class="ig-comment"><strong data-no-translate>{{ c.user }}</strong> {{ c.text }} <small>{{ c.ago }}</small></p>

        <form class="ig-add" @submit.prevent="addComment">
            <input v-model="comment.body" required maxlength="1000" placeholder="Add a comment…" aria-label="Comment">
            <button type="submit" :disabled="comment.processing || !comment.body">Post</button>
        </form>

        <Modal v-if="modal" @close="modal = ''">
            <template v-if="modal === 'share'">
                <h2>{{ copied ? 'Link copied' : 'Copy this link' }}</h2>
                <p>{{ link() }}</p>
            </template>
            <template v-else-if="post.mine">
                <h2>Delete post</h2>
                <p>This removes your post for everyone.</p>
                <button type="button" class="btn co-small" @click="remove">Delete post</button>
            </template>
            <template v-else>
                <h2>Report post</h2>
                <p>Reported posts go to admin review. The admin can remove the post or block the user.</p>
                <button type="button" class="btn co-small" @click="report">Report &amp; hide</button>
            </template>
        </Modal>
    </article>
</template>

<style scoped>
.ig-post { background: #fff; border: 1px solid #e6e9ef; border-radius: 12px; margin-bottom: 20px; overflow: hidden; }
.ig-head { display: flex; align-items: center; gap: 10px; padding: 12px 14px; }
.ig-avatar { width: 40px; height: 40px; border-radius: 50%; padding: 2px; background: #d8dee8; display: grid; place-items: center; flex: none; }
.ig-avatar.verified { background: linear-gradient(45deg, #f9a825, #e0261f, #b02a8f); }
.ig-avatar span { width: 100%; height: 100%; border-radius: 50%; background: #fff; border: 2px solid #fff; display: grid; place-items: center; font-size: 13px; font-weight: 700; color: #1b2430; }
.ig-who { display: grid; line-height: 1.25; min-width: 0; flex: 1; }
.ig-who strong { font-size: 14px; display: inline-flex; align-items: center; gap: 4px; }
.ig-who small { color: #6b7685; font-size: 12px; }
.ig-tick { width: 15px; height: 15px; }
.ig-more { background: none; border: 0; font-size: 22px; line-height: 1; cursor: pointer; color: #1b2430; padding: 4px 8px; }
.ig-tile { min-height: 260px; padding: 28px 24px; display: flex; flex-direction: column; justify-content: center; gap: 14px; color: #fff; background: linear-gradient(135deg, #1b2430, #3a4a63); }
.ig-tile.incident { background: linear-gradient(135deg, #e0261f, #f9a825); }
.ig-tile-type { align-self: flex-start; background: rgba(255, 255, 255, .22); padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; letter-spacing: .02em; }
.ig-tile-text { margin: 0; font-size: 22px; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; }
.ig-tile-place { font-size: 13px; opacity: .9; }
.ig-file { display: block; margin: 8px 14px 0; font-size: 13px; color: #6b7685; }
.ig-media { display: block; width: 100%; max-height: 560px; object-fit: cover; background: #000; }
.ig-type { margin: 0 14px 4px; font-size: 12px; font-weight: 700; color: #e0261f; }
.ig-comment small { color: #6b7685; margin-left: 4px; }
.ig-actions { display: flex; gap: 4px; padding: 8px 8px 0; }
.ig-btn { background: none; border: 0; padding: 6px; cursor: pointer; color: #1b2430; display: grid; transition: transform .12s; }
.ig-btn:active { transform: scale(1.2); }
.ig-btn svg { width: 26px; height: 26px; }
.ig-likes { margin: 2px 14px 4px; font-weight: 700; font-size: 14px; }
.ig-caption, .ig-comment { margin: 0 14px 4px; font-size: 14px; line-height: 1.4; overflow-wrap: anywhere; }
.ig-link { background: none; border: 0; padding: 0; margin: 0 14px 4px; color: #6b7685; font-size: 14px; cursor: pointer; }
.ig-add { display: flex; align-items: center; gap: 8px; border-top: 1px solid #eef0f4; margin-top: 10px; padding: 8px 14px; }
.ig-add input { flex: 1; border: 0; outline: 0; font-size: 14px; min-height: 36px; background: transparent; }
.ig-add button { background: none; border: 0; color: #0095f6; font-weight: 700; cursor: pointer; }
.ig-add button:disabled { opacity: .4; cursor: default; }
</style>
