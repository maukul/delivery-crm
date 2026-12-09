import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Checkbox from './Checkbox.vue';
import FormField from './FormField.vue';

function story(checked: boolean, field: Record<string, unknown> = {}, input: Record<string, unknown> = {}) {
    return () => ({
        components: { Checkbox, FormField },
        setup: () => ({ checked: ref(checked), field: { label: 'Крихкий вантаж', layout: 'inline', ...field }, input }),
        template: '<div class="w-(--layout-field)"><FormField v-bind="field"><Checkbox v-bind="input" v-model="checked" /></FormField></div>',
    });
}

const meta: Meta<typeof Checkbox> = { title: 'Form/Checkbox', component: Checkbox };

export default meta;

type Story = StoryObj<typeof Checkbox>;

export const Default: Story = { render: story(false) };

export const Checked: Story = { render: story(true) };

export const Hover: Story = { render: story(false), parameters: { pseudo: { hover: ['button'] } } };

export const Focus: Story = { render: story(true), parameters: { pseudo: { focusVisible: ['button'] } } };

export const Pressed: Story = { render: story(false), parameters: { pseudo: { active: ['button'] } } };

export const Disabled: Story = { render: story(true, {}, { disabled: true }) };

export const Error: Story = {
    render: story(false, { label: 'Погоджуюся з умовами доставки', required: true, error: 'Позначте згоду з умовами доставки.' }),
};
