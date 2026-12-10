import type { Meta, StoryObj } from '@storybook/vue3-vite';
import AppFooter from './AppFooter.vue';

const meta: Meta<typeof AppFooter> = {
    title: 'Shell/AppFooter',
    component: AppFooter,
    parameters: { layout: 'fullscreen' },
};

export default meta;

type Story = StoryObj<typeof AppFooter>;

export const Default: Story = {};
