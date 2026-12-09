import type { Meta, StoryObj } from '@storybook/vue3-vite';
import FormField from './FormField.vue';
import TextInput from './TextInput.vue';

function story(field: Record<string, unknown>, input: Record<string, unknown> = {}) {
    return () => ({
        components: { FormField, TextInput },
        setup: () => ({ field, input }),
        template: `
            <div class="w-(--layout-field)">
                <FormField v-bind="field"><TextInput v-bind="input" model-value="Київ" /></FormField>
            </div>
        `,
    });
}

const meta: Meta<typeof FormField> = {
    title: 'Form/FormField',
    component: FormField,
};

export default meta;

type Story = StoryObj<typeof FormField>;

export const Default: Story = { render: story({ label: 'Назва' }) };

export const Required: Story = { render: story({ label: 'Назва', required: true }) };

export const WithHint: Story = { render: story({ label: 'Код', hint: 'Два латинські літери за ISO 3166-1, наприклад UA.' }) };

export const Error: Story = {
    render: story({ label: 'Назва', required: true, error: 'Поле «Назва» обов’язкове. Введіть назву українською.' }),
};

export const Computed: Story = { render: story({ label: 'Об’ємна вага', hint: 'Обчислюється з габаритів.' }, { readonly: true }) };

export const LongLabel: Story = {
    render: story({ label: 'Найменування одержувача відповідно до митної декларації (повне юридичне найменування)', required: true }),
};
