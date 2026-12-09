import type { Meta, StoryObj } from '@storybook/vue3-vite';
import FormField from './FormField.vue';
import TextInput from './TextInput.vue';

function story(input: Record<string, unknown> = {}, field: Record<string, unknown> = {}) {
    return () => ({
        components: { FormField, TextInput },
        setup: () => ({ field: { label: 'Примітка', ...field }, input }),
        template: `
            <div class="w-(--layout-field)">
                <FormField v-bind="field"><TextInput v-bind="input" model-value="Доставити до 18:00" /></FormField>
            </div>
        `,
    });
}

const meta: Meta<typeof TextInput> = {
    title: 'Form/TextInput',
    component: TextInput,
};

export default meta;

type Story = StoryObj<typeof TextInput>;

export const Default: Story = { render: story() };

export const Hover: Story = { render: story(), parameters: { pseudo: { hover: ['input'] } } };

export const Focus: Story = { render: story(), parameters: { pseudo: { focusVisible: ['input'] } } };

export const Pressed: Story = { render: story(), parameters: { pseudo: { active: ['input'] } } };

export const Disabled: Story = { render: story({ disabled: true }) };

export const Error: Story = { render: story({}, { error: 'Текст задовгий: 312 символів. Скоротіть до 255.' }) };

export const Computed: Story = { render: story({ readonly: true }) };
