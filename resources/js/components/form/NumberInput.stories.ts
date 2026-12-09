import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import FormField from './FormField.vue';
import NumberInput from './NumberInput.vue';

function story(value: number | string | null, input: Record<string, unknown> = { unit: 'kg' }, field: Record<string, unknown> = {}) {
    return () => ({
        components: { FormField, NumberInput },
        setup: () => ({ value: ref(value), input, field: { label: 'Фактична вага', ...field } }),
        template: `
            <div class="flex w-(--layout-field) flex-col gap-2">
                <FormField v-bind="field"><NumberInput v-bind="input" v-model="value" /></FormField>
                <p class="text-small text-text-muted">value: {{ JSON.stringify(value) }}</p>
            </div>
        `,
    });
}

const meta: Meta<typeof NumberInput> = {
    title: 'Form/NumberInput',
    component: NumberInput,
};

export default meta;

type Story = StoryObj<typeof NumberInput>;

export const Default: Story = { render: story(12.5) };

export const Currency: Story = { render: story(1234.56, { currency: 'UAH' }, { label: 'Оголошена вартість' }) };

export const Hover: Story = { render: story(12.5), parameters: { pseudo: { hover: ['input'] } } };

export const Focus: Story = { render: story(12.5), parameters: { pseudo: { focusVisible: ['input'] } } };

export const Pressed: Story = { render: story(12.5), parameters: { pseudo: { active: ['input'] } } };

export const Disabled: Story = { render: story(12.5, { unit: 'kg', disabled: true }) };

export const Error: Story = { render: story(-1, { unit: 'kg' }, { error: 'Вага має бути від 0 до 1000 кг.' }) };

export const Computed: Story = { render: story(0.125, { unit: 'm3', readonly: true }, { label: 'Об’єм' }) };
