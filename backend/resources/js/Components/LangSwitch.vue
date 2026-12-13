<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { chooseLanguage, chosenLanguage } from '../i18n';

const current = chosenLanguage();
const user = () => usePage().props.auth?.user;

function pick(language) {
    if (!user()) return chooseLanguage(language);
    router.post('/language', { language }, { preserveScroll: true, onSuccess: () => chooseLanguage(language) });
}
</script>

<template>
    <div class="lang-switch" role="radiogroup" aria-label="Language">
        <label v-for="[value, label] in [['en', 'English'], ['hi', 'हिंदी']]" :key="value" :class="{ selected: current === value }">
            <input type="radio" name="language" :value="value" :checked="current === value" @change="pick(value)"><span data-no-translate>{{ label }}</span>
        </label>
    </div>
</template>
