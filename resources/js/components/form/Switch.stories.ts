import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import FormField from './FormField.vue';
import Switch from './Switch.vue';

function story(enabled: boolean, field: Record<string, unknown> = {}, input: Record<string, unknown> = {}) {
    return () => ({
        components: { Switch, FormField },
        setup: () => ({ enabled: ref(enabled), field: { label: 'Надсилати сповіщення одержувачу', layout: 'inline', ...field }, input }),
        template: '<div class="w-(--layout-field)"><FormField v-bind="field"><Switch v-bind="input" v-model="enabled" /></FormField></div>',
    });
}

const meta: Meta<typeof Switch> = { title: 'Form/Switch', component: Switch };

export default meta;

type Story = StoryObj<typeof Switch>;

export const Off: Story = { render: story(false) };

export const On: Story = { render: story(true) };

export const Hover: Story = { render: story(false), parameters: { pseudo: { hover: ['button'] } } };

export const Focus: Story = { render: story(true), parameters: { pseudo: { focusVisible: ['button'] } } };

export const Pressed: Story = { render: story(false), parameters: { pseudo: { active: ['button'] } } };

export const Disabled: Story = { render: story(true, {}, { disabled: true }) };

export const Error: Story = { render: story(false, { error: 'Сповіщення недоступні: в одержувача немає телефону.' }) };
