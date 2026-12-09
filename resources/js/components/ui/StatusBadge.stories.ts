import type { Meta, StoryObj } from '@storybook/vue3-vite';
import StatusBadge, { type StatusTone } from './StatusBadge.vue';

const tones: StatusTone[] = ['gray', 'blue', 'cyan', 'violet', 'green', 'yellow', 'orange', 'red'];

const meta: Meta<typeof StatusBadge> = {
    title: 'Components/StatusBadge',
    component: StatusBadge,
};

export default meta;

type Story = StoryObj<typeof StatusBadge>;

export const Tones: Story = {
    render: () => ({
        components: { StatusBadge },
        setup: () => ({ tones }),
        template: '<div class="flex flex-wrap gap-2"><StatusBadge v-for="tone in tones" :key="tone" :tone="tone">{{ tone }}</StatusBadge></div>',
    }),
};

export const LongText: Story = {
    render: () => ({
        components: { StatusBadge },
        template: '<div class="w-40"><StatusBadge tone="orange">Очікує митного оформлення в пункті призначення</StatusBadge></div>',
    }),
};
