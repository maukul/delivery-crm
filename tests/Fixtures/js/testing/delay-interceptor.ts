import { http } from '@inertiajs/vue3';

/**
 * Hold back a request to this path, or one whose query parameter has this value, so a
 * browser test can watch a request in progress or make one answer arrive after a newer one.
 */
export type DelayRule = ({ path: string } | { param: string; value: string }) & { ms: number };

declare global {
    interface Window {
        /**
         * Rules a browser test sets on the open page.
         */
        __requestDelays?: DelayRule[];
    }
}

http.onRequest(async (config) => {
    const url = new URL(config.url, window.location.origin);
    const rule = window.__requestDelays?.find((candidate) =>
        'path' in candidate ? url.pathname === candidate.path : url.searchParams.get(candidate.param) === candidate.value,
    );

    if (rule) {
        await new Promise((resolve) => setTimeout(resolve, rule.ms));
    }

    return config;
});
