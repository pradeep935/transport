<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Badge from '../ui/Badge.vue';
import Modal from '../ui/Modal.vue';
import { send } from '../../lib/actions';

const props = defineProps({ post: Object });
const modal = ref('');
const comment = useForm({ body: '' });
const addComment = () => comment.post(`/app/posts/${props.post.id}/comments`, { preserveScroll: true, preserveState: true, onSuccess: () => comment.reset() });
const copied = ref(false);
const link = () => `${window.location.origin}/app/community#post-${props.post.id}`;

async function share() {
    copied.value = await (navigator.clipboard?.writeText(link()).then(() => true, () => false) ?? false);
    modal.value = 'share';
}

function report() {
    modal.value = '';
    send(`/app/posts/${props.post.id}/report`);
}
</script>

<template>
    <article :id="`post-${post.id}`" class="op-post">
        <p class="op-post-type">{{ post.incident ? `⚠️ ${post.type} · ${post.incident}` : post.type }}</p>
        <p>
            <strong>{{ post.user }}</strong>{{ ' ' }}
            <Badge :tone="post.verified ? 'green' : ''">{{ post.verified ? `Verified ${post.role}` : post.role }}</Badge>
            <small> {{ post.ago }}</small>
        </p>
        <p v-if="post.place"><small>📍 {{ post.place }}</small></p>
        <p>{{ post.text }}</p>
        <p v-if="post.media" class="op-media">📎 {{ post.media }}</p>
        <div class="op-post-actions">
            <button type="button" class="btn co-small ghost" :aria-pressed="post.liked" @click="send(`/app/posts/${post.id}/like`)">👍 Useful {{ post.likes }}</button>
            <button type="button" class="btn co-small ghost" @click="modal = 'comments'">💬 {{ post.comments.length }} Comments</button>
            <button type="button" class="btn co-small ghost" @click="share">↗ Share</button>
            <button type="button" class="btn co-small ghost" @click="modal = 'report'">⚑ Report</button>
        </div>

        <Modal v-if="modal" @close="modal = ''">
            <template v-if="modal === 'comments'">
                <h2>Comments</h2>
                <p v-for="(text, i) in post.comments" :key="i" class="op-comment">{{ text }}</p>
                <p v-if="!post.comments.length">No comments yet.</p>
                <form class="op-row" @submit.prevent="addComment">
                    <input v-model="comment.body" class="op-input" required maxlength="1000" placeholder="Write a comment" aria-label="Comment">
                    <button class="btn co-small" :disabled="comment.processing">Add</button>
                </form>
            </template>
            <template v-else-if="modal === 'share'">
                <h2>{{ copied ? 'Link copied' : 'Copy this link' }}</h2>
                <p>{{ link() }}</p>
            </template>
            <template v-else>
                <h2>Report post</h2>
                <p>Reported posts go to admin review. The admin can remove the post or block the user.</p>
                <button type="button" class="btn co-small" @click="report">Report &amp; hide</button>
            </template>
        </Modal>
    </article>
</template>
