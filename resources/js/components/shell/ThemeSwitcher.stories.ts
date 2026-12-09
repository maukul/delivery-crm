import type { Meta, StoryObj } from '@storybook/vue3-vite';
import ThemeSwitcher from './ThemeSwitcher.vue';

const meta: Meta<typeof ThemeSwitcher> = {
    title: 'Shell/ThemeSwitcher',
    component: ThemeSwitcher,
};

export default meta;

type Story = StoryObj<typeof ThemeSwitcher>;

export const Default: Story = {};

/**
 * Three choices; «Same as system» by default.
 */
export const Open: Story = {
    args: { defaultOpen: true },
    render: (args) => ({
        components: { ThemeSwitcher },
        setup: () => ({ args }),
        template: '<div class="flex h-40 justify-end"><ThemeSwitcher v-bind="args" /></div>',
    }),
};
