<script setup>
// Searchable dropdown of { id, name }.
import { computed, ref, useId, watch } from 'vue';

const props = defineProps({ options: Array, placeholder: String, disabled: Boolean });
const model = defineModel();
const id = useId();
const open = ref(false);
const active = ref(0);
const selected = computed(() => props.options.find((o) => o.id === Number(model.value)));
const query = ref('');
watch(selected, (option) => (query.value = option?.name ?? ''), { immediate: true });

const matches = computed(() => {
    const q = query.value.trim().toLowerCase();
    return q === (selected.value?.name ?? '').toLowerCase() ? props.options : props.options.filter((o) => o.name.toLowerCase().includes(q));
});

function show() {
    open.value = true;
    active.value = 0;
}

function pick(option) {
    if (!option) return;
    model.value = option.id;
    query.value = option.name;
    open.value = false;
}

function leave() {
    open.value = false;
    query.value = selected.value?.name ?? '';
}

function onKey(event) {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (!open.value) return show();
        active.value = (active.value + (event.key === 'ArrowDown' ? 1 : matches.value.length - 1)) % Math.max(1, matches.value.length);
    } else if (event.key === 'Enter' && open.value) {
        event.preventDefault();
        pick(matches.value[active.value]);
    } else if (event.key === 'Escape') {
        leave();
    }
}
</script>

<template>
    <div class="combo">
        <input v-bind="$attrs" v-model="query" type="text" role="combobox" autocomplete="off" spellcheck="false" :aria-expanded="open" :aria-controls="`${id}-list`" :placeholder="placeholder" :disabled="disabled" @focus="show(); $event.target.select()" @input="show" @keydown="onKey" @blur="leave">
        <ul v-if="open && !disabled" :id="`${id}-list`" class="combo-list" role="listbox">
            <li v-for="(option, i) in matches" :key="option.id" role="option" :class="{ active: i === active }" :aria-selected="option.id === Number(model)" @mousedown.prevent="pick(option)">{{ option.name }}</li>
            <li v-if="!matches.length" class="combo-empty" role="option" aria-disabled="true">No matches</li>
        </ul>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>
