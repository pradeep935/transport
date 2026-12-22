<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';

// selects: [{ param, label, value, default, options: [[value, label]] }]. A value equal to its default is left out of the address.
// keep: other query values that must survive a filter change.
const props = defineProps({ url: String, selects: Array, q: String, placeholder: String, perPage: { type: Number, default: 25 }, keep: { type: Object, default: () => ({}) } });
const values = ref(Object.fromEntries(props.selects.map((s) => [s.param, s.value])));
const query = ref(props.q || '');
const size = ref(props.perPage);

const isFiltered = computed(() => props.selects.some((s) => s.value !== s.default) || props.q);

const go = (state, text, rows) => {
    const params = { ...props.keep };
    props.selects.forEach((s) => { if (state[s.param] !== s.default) { params[s.param] = state[s.param]; } });
    if (text) { params.q = text; }
    if (rows !== 25) { params.per_page = rows; }
    router.get(props.url, params, { preserveState: true });
};
const apply = () => go(values.value, query.value.trim(), size.value);
const clear = () => {
    values.value = Object.fromEntries(props.selects.map((s) => [s.param, s.default]));
    query.value = '';
    size.value = 25;
    apply();
};
</script>

<template>
    <form class="op-filterbar" role="search" @submit.prevent="apply">
        <label v-for="s in selects" :key="s.param" class="op-field"><span>{{ s.label }}</span>
            <select v-model="values[s.param]" @change="apply">
                <option v-for="[value, name] in s.options" :key="value" :value="value">{{ name }}</option>
            </select>
        </label>
        <label class="op-field"><span>Rows per page</span>
            <select v-model.number="size" @change="apply"><option :value="25">25</option><option :value="50">50</option><option :value="100">100</option></select>
        </label>
        <label class="op-field"><span>Search</span><input v-model="query" :placeholder="placeholder"></label>
        <button class="btn co-small" type="submit">Search</button>
        <button v-if="isFiltered" class="btn-ghost co-small" type="button" @click="clear">Clear filters</button>
    </form>
</template>

<style scoped>
.op-filterbar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; margin-bottom: 16px; }
.op-filterbar .op-field { display: grid; gap: 4px; font-size: 13px; font-weight: 600; min-width: 170px; }
.op-filterbar .op-field select, .op-filterbar .op-field input { min-height: 40px; padding: 8px 12px; border: 1px solid #d8dee8; border-radius: 8px; background: #fff; font-weight: 400; }
.btn-ghost { background: none; border: 0; color: var(--danger); font-weight: 600; cursor: pointer; min-height: 40px; }
</style>
