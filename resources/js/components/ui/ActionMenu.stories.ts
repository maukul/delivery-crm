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
 * Regular items, open.
 */
export const Open: Story = {
    args: { defaultOpen: true, items: items.slice(0, 2) },
};

/**
 * An item that cannot run now.
 */
export const DisabledItem: Story = {
    args: { defaultOpen: true, items: items.slice(0, 3) },
};

/**
 * The irreversible action, last and in the error colour.
 */
export const DangerItem: Story = {
    args: { defaultOpen: true, items },
};

/**
 * Pointer over an item and keyboard focus on it look the same: Reka highlights the item in both cases.
 */

export const HighlightedItem: Story = {
    play: async ({ canvasElement }) => {
        const trigger = within(canvasElement).getByRole('button');

        trigger.focus();
        await userEvent.keyboard('{Enter}');
    },
};

export const PressedItem: Story = {
    args: { defaultOpen: true, items: items.slice(0, 2) },
    parameters: { pseudo: { active: ['[role=menuitem]'] } },
};
