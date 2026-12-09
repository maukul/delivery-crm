import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { emitRouterEvent } from '../../../../.storybook/mocks/inertia';
import TopProgress from './TopProgress.vue';

const meta: Meta<typeof TopProgress> = {
    title: 'Shell/TopProgress',
    component: TopProgress,
};

export default meta;

type Story = StoryObj<typeof TopProgress>;

export const Loading: Story = {
    play: async () => {
        emitRouterEvent('start');

        await new Promise((resolve) => setTimeout(resolve, 300));
    },
};
