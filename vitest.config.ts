import type { PluginOption } from 'vite';
import { defineConfig, mergeConfig } from 'vitest/config';
import viteConfig from './vite.config.js';

/**
 * The Laravel plugin only wires entry points and the dev server, and it
 * refuses to start a dev server when `CI` is set, so tests run without it.
 */
function isLaravelPlugin(plugin: PluginOption): boolean {
    return typeof plugin === 'object' && plugin !== null && 'name' in plugin && plugin.name.startsWith('laravel');
}

const { plugins = [], ...sharedConfig } = viteConfig;

/**
 * Frontend logic runs in two time zones, so date formatting cannot
 * depend on the machine that runs the tests.
 */
export default mergeConfig(
    { ...sharedConfig, plugins: plugins.flat(Infinity).filter((plugin) => !isLaravelPlugin(plugin)) },
    defineConfig({
        test: {
            include: ['resources/js/**/*.test.ts'],
            projects: [
                { extends: true, test: { name: 'utc', env: { TZ: 'UTC' } } },
                { extends: true, test: { name: 'new-york', env: { TZ: 'America/New_York' } } },
            ],
        },
    }),
);
