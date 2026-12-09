import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { userEvent, within } from 'storybook/test';
import ActionMenu, { type ActionMenuItem } from './ActionMenu.vue';

const items: ActionMenuItem[] = [
    { key: 'edit', label: 'Редагувати', icon: 'pencil' },
    { key: 'duplicate', label: 'Створити копію', icon: 'files' },
    { key: 'print', label: 'Друкувати накладну', icon: 'printer', disabled: true },
    { key: 'trash', label: 'Перенести в кошик', icon: 'trash-2', separated: true },
    { key: 'forceDelete', label: 'Видалити остаточно', icon: 'trash-2', danger: true },
];

const meta: Meta<typeof ActionMenu> = {
    title: 'Components/ActionMenu',
    component: ActionMenu,
    args: { items },
    render: (args) => ({
        components: { ActionMenu },
        setup: () => ({ args }),
        template: '<div class="flex h-80 justify-center p-6"><ActionMenu v-bind="args" /></div>',
    }),
};

export default meta;

type Story = StoryObj<typeof ActionMenu>;

export const Default: Story = {};

/**
 * Regular, unavailable and dangerous items.
 */
export const Open: Story = {
    args: { defaultOpen: true },
};

/**
 * Opened from the keyboard: the highlighted item has focus.
 */
export const HighlightedItem: Story = {
    play: async ({ canvasElement }) => {
        const trigger = within(canvasElement).getByRole('button');

        trigger.focus();
        await userEvent.keyboard('{Enter}');
    },
};
