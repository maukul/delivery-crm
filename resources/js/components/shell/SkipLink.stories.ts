import type { Meta, StoryObj } from '@storybook/vue3-vite';
import SkipLink from './SkipLink.vue';

const meta: Meta<typeof SkipLink> = {
    title: 'Shell/SkipLink',
    component: SkipLink,
};

export default meta;

type Story = StoryObj<typeof SkipLink>;

/**
 * Hidden until it receives keyboard focus as the first stop of the page.
 */
export const Focus: Story = { parameters: { pseudo: { focus: ['a'] } } };
