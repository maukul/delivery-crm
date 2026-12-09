import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Dialog from './Dialog.vue';

const meta: Meta<typeof Dialog> = {
    title: 'Components/Dialog',
    component: Dialog,
    render: (args) => ({
        components: { Dialog },
        setup: () => ({ args, open: ref(true) }),
        template: '<Dialog v-bind="args" v-model:open="open" />',
    }),
};

export default meta;

type Story = StoryObj<typeof Dialog>;

export const Confirm: Story = {
    args: {
        variant: 'confirm',
        title: 'Перенести в кошик?',
        description: 'Запис «Київ» буде перенесено в кошик. Його можна відновити.',
        confirmLabel: 'Видалити в кошик',
    },
};

export const Irreversible: Story = {
    args: {
        variant: 'irreversible',
        title: 'Видалити остаточно?',
        description: 'Запис «Київ» буде видалено назавжди. Цю дію не можна скасувати.',
        confirmLabel: 'Видалити остаточно',
    },
};

export const Discard: Story = {
    args: {
        variant: 'irreversible',
        title: 'Закрити без збереження?',
        description: 'Внесені зміни буде втрачено.',
        confirmLabel: 'Закрити без збереження',
        cancelLabel: 'Продовжити редагування',
    },
};

export const Processing: Story = {
    args: { ...Confirm.args, processing: true, processingLabel: 'Видалення…' },
};

export const Form: Story = {
    args: { variant: 'form', title: 'Новий контакт', confirmLabel: 'Зберегти' },
    render: (args) => ({
        components: { Dialog },
        setup: () => ({ args, open: ref(true) }),
        template: `
            <Dialog v-bind="args" v-model:open="open">
                <label class="flex flex-col gap-1 text-label">
                    Ім’я
                    <input class="focus-ring h-8 rounded-sm border border-border-field bg-surface px-2 text-body" />
                </label>
            </Dialog>
        `,
    }),
};
