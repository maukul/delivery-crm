import type { Meta, StoryObj } from '@storybook/vue3-vite';
import ErrorSummary, { type FormError } from './ErrorSummary.vue';

const errors: FormError[] = [
    { field: 'name.en', id: 'field-name-en', message: 'Поле «Назва (англійська)» обов’язкове.' },
    { field: 'code', id: 'field-code', message: 'Код «UA» вже має запис «Україна».' },
    { field: 'weight', id: 'field-weight', message: 'Вага має бути від 0 до 1000 кг.' },
];

const meta: Meta<typeof ErrorSummary> = {
    title: 'Form/ErrorSummary',
    component: ErrorSummary,
    render: (args) => ({
        components: { ErrorSummary },
        setup: () => ({ args }),
        template: '<div class="w-(--layout-dialog-md)"><ErrorSummary v-bind="args" /></div>',
    }),
};

export default meta;

type Story = StoryObj<typeof ErrorSummary>;

export const Default: Story = { args: { errors } };

export const SingleError: Story = { args: { errors: errors.slice(0, 1) } };
