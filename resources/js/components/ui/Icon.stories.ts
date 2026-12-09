import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Icon from './Icon.vue';
import { icons, type IconName } from './icons';

const meta: Meta<typeof Icon> = {
    title: 'Components/Icon',
    component: Icon,
    args: { name: 'package', size: 16 },
};

export default meta;

type Story = StoryObj<typeof Icon>;

export const Default: Story = {};

export const Sizes: Story = {
    render: (args) => ({
        components: { Icon },
        setup: () => ({ args }),
        template: `
            <div class="flex items-end gap-4 text-text">
                <Icon v-bind="args" :size="16" />
                <Icon v-bind="args" :size="20" />
                <Icon v-bind="args" :size="32" />
            </div>
        `,
    }),
};

export const WithLabel: Story = {
    args: { name: 'circle-alert', label: 'Error' },
};

export const AllIcons: Story = {
    render: () => ({
        components: { Icon },
        setup: () => ({ names: Object.keys(icons) as IconName[] }),
        template: `
            <ul class="grid grid-cols-6 gap-3 text-text">
                <li v-for="name in names" :key="name" class="flex items-center gap-2">
                    <Icon :name="name" />
                    <code class="font-mono text-mono text-text-muted">{{ name }}</code>
                </li>
            </ul>
        `,
    }),
};
