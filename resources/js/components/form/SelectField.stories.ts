import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import FormField from './FormField.vue';
import SelectField, { type SelectOption } from './SelectField.vue';

const options: SelectOption[] = [
    { value: 'kyiv', label: 'Київська область' },
    { value: 'lviv', label: 'Львівська область' },
    { value: 'odesa', label: 'Одеська область' },
    { value: 'crimea', label: 'Автономна Республіка Крим', disabled: true },
];

function story(value: string | null, field: Record<string, unknown> = {}, input: Record<string, unknown> = {}) {
    return () => ({
        components: { SelectField, FormField },
        setup: () => ({ value: ref(value), options, field: { label: 'Регіон', ...field }, input }),
        template: '<div class="w-(--layout-field) pb-48"><FormField v-bind="field"><SelectField v-bind="input" v-model="value" :options="options" /></FormField></div>',
    });
}

const meta: Meta<typeof SelectField> = { title: 'Form/SelectField', component: SelectField };

export default meta;

type Story = StoryObj<typeof SelectField>;

export const Default: Story = { render: story('lviv') };

export const Placeholder: Story = { render: story(null) };

export const Hover: Story = { render: story('lviv'), parameters: { pseudo: { hover: ['button'] } } };

export const Focus: Story = { render: story('lviv'), parameters: { pseudo: { focusVisible: ['button'] } } };

export const Pressed: Story = { render: story('lviv'), parameters: { pseudo: { active: ['button'] } } };

export const Disabled: Story = { render: story('lviv', {}, { disabled: true }) };

export const Error: Story = { render: story(null, { required: true, error: 'Виберіть регіон.' }) };
