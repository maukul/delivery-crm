import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vite';

/**
 * The showcase builds without the Laravel plugin and without Laravel's public folder,
 * which holds the app entry and its builds.
 */
export default defineConfig({
    publicDir: false,
    plugins: [vue(), tailwindcss()],
    resolve: {
        alias: {
            '@inertiajs/vue3': new URL('./mocks/inertia.ts', import.meta.url).pathname,
        },
    },
});
