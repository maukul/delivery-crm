import type { Meta, StoryObj } from '@storybook/vue3-vite';
import FormField from './FormField.vue';
import TextArea from './TextArea.vue';

function story(input: Record<string, unknown> = {}, field: Record<string, unknown> = {}) {
    return () => ({
        components: { FormField, TextArea },
        setup: () => ({ field: { label: 'Примітка', ...field }, input }),
        template: `
            <div class="w-(--layout-field)">
                <FormField v-bind="field"><TextArea v-bind="input" model-value="Доставити до 18:00" /></FormField>
            </div>
        `,
    });
}

const meta: Meta<typeof TextArea> = {
    title: 'Form/TextArea',
    component: TextArea,
};

export default meta;

type Story = StoryObj<typeof TextArea>;

export const Default: Story = { render: story() };

export const Hover: Story = { render: story(), parameters: { pseudo: { hover: ['textarea'] } } };

export const Focus: Story = { render: story(), parameters: { pseudo: { focusVisible: ['textarea'] } } };

export const Pressed: Story = { render: story(), parameters: { pseudo: { active: ['textarea'] } } };

export const Disabled: Story = { render: story({ disabled: true }) };

export const Error: Story = { render: story({}, { error: 'Текст задовгий: 312 символів. Скоротіть до 255.' }) };

export const Computed: Story = { render: story({ readonly: true }) };
