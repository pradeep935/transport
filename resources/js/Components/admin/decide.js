import { router } from '@inertiajs/vue3';

// Verify or reject one document or KYC check. Rejecting asks for the reason.
export function decide(url, verify, name) {
    const reason = verify ? null : window.prompt(`Why is "${name}" rejected?`);
    if (!verify && !reason?.trim()) return;
    router.post(url, { verify, reason }, { preserveScroll: true });
}
