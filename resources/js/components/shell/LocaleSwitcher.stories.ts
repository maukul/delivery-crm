import type { Meta, StoryObj } from '@storybook/vue3-vite';
import LocaleSwitcher from './LocaleSwitcher.vue';

const meta: Meta<typeof LocaleSwitcher> = {
    title: 'Shell/LocaleSwitcher',
    component: LocaleSwitcher,
};

export default meta;

type Story = StoryObj<typeof LocaleSwitcher>;

export const Default: Story = {};

/**
 * Languages by their own names; the current one is checked.
 */
export const Open: Story = {
    args: { defaultOpen: true },
    render: (args) => ({
        components: { LocaleSwitcher },
        setup: () => ({ args }),
        template: '<div class="flex h-40 justify-end"><LocaleSwitcher v-bind="args" /></div>',
    }),
};
