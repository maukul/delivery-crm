import type { Meta, StoryObj } from '@storybook/vue3-vite';
import LoadingIndicator from './LoadingIndicator.vue';

const meta: Meta<typeof LoadingIndicator> = {
    title: 'Components/LoadingIndicator',
    component: LoadingIndicator,
};

export default meta;

type Story = StoryObj<typeof LoadingIndicator>;

export const Inline: Story = {};

export const Skeleton: Story = {
    args: { variant: 'skeleton', lines: 4 },
    render: (args) => ({
        components: { LoadingIndicator },
        setup: () => ({ args }),
        template: '<div class="w-(--layout-field)"><LoadingIndicator v-bind="args" /></div>',
    }),
};
