import type { StorybookConfig } from '@storybook/vue3-vite';

const config: StorybookConfig = {
    framework: '@storybook/vue3-vite',
    core: {
        builder: {
            name: '@storybook/builder-vite',
            options: { viteConfigPath: '.storybook/vite.config.ts' },
        },
        disableTelemetry: true,
    },
    stories: ['../resources/js/**/*.stories.ts'],
    addons: ['@storybook/addon-a11y', 'storybook-addon-pseudo-states'],
};

export default config;
