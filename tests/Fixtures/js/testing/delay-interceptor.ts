import { http } from '@inertiajs/vue3';

/**
 * Hold back a request whose query parameter has this value, so a browser test
 * can make one answer arrive after a newer one.
 */
export type DelayRule = {
    param: string;
    value: string;
    ms: number;
};

declare global {
    interface Window {
        /**
         * Rules a browser test sets on the open page.
         */
        __requestDelays?: DelayRule[];
    }
}

http.onRequest(async (config) => {
    const query = new URL(config.url, window.location.origin).searchParams;
    const rule = window.__requestDelays?.find(({ param, value }) => query.get(param) === value);

    if (rule) {
        await new Promise((resolve) => setTimeout(resolve, rule.ms));
    }

    return config;
});
