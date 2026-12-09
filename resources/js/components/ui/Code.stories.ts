import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Code from './Code.vue';

const meta: Meta<typeof Code> = {
    title: 'Components/Code',
    component: Code,
};

export default meta;

type Story = StoryObj<typeof Code>;

export const Default: Story = {
    render: () => ({
        components: { Code },
        template: '<p class="text-body text-text"><Code>UA-0001234567</Code></p>',
    }),
};
