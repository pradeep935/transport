import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { startTranslation } from './i18n';

const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    title: (title) => (title ? `${title} | Wheeltrack` : 'Wheeltrack'),
    // Each screen is downloaded when it is first opened.
    resolve: (name) => pages[`./Pages/${name}.vue`](),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
        startTranslation(props.initialPage.props.auth?.user?.language);
    },
});
