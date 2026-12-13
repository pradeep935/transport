import { router } from '@inertiajs/vue3';

/** A button that changes something on the server, staying where the user is. */
export const send = (url, data = {}) => router.post(url, data, { preserveScroll: true, preserveState: true });

export function query(name) {
    return new URLSearchParams(window.location.search).get(name);
}
