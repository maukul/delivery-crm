import { defineConfig, mergeConfig } from 'vitest/config';
import viteConfig from './vite.config.js';

/**
 * Frontend logic runs in two time zones, so date formatting cannot
 * depend on the machine that runs the tests.
 */
export default mergeConfig(
    viteConfig,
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
