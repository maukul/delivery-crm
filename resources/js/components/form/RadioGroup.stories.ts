import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import FormField from './FormField.vue';
import RadioGroup, { type RadioOption } from './RadioGroup.vue';

const options: RadioOption[] = [
    { value: 'door', label: 'До дверей' },
    { value: 'branch', label: 'У відділення' },
    { value: 'locker', label: 'У поштомат' },
];

function story(value: string | null, field: Record<string, unknown> = {}, input: Record<string, unknown> = {}) {
    return () => ({
        components: { RadioGroup, FormField },
        setup: () => ({ value: ref(value), options, field: { label: 'Спосіб доставки', layout: 'group', ...field }, input }),
        template: '<div class="w-(--layout-field)"><FormField v-bind="field"><RadioGroup v-bind="input" v-model="value" :options="options" /></FormField></div>',
    });
}

const meta: Meta<typeof RadioGroup> = { title: 'Form/RadioGroup', component: RadioGroup };

export default meta;

type Story = StoryObj<typeof RadioGroup>;

export const Default: Story = { render: story('branch') };

export const Hover: Story = { render: story('branch'), parameters: { pseudo: { hover: ['button'] } } };

export const Focus: Story = { render: story('branch'), parameters: { pseudo: { focusVisible: ['button[data-state=checked]'] } } };

export const Pressed: Story = { render: story('branch'), parameters: { pseudo: { active: ['button'] } } };

export const Disabled: Story = { render: story('branch', {}, { disabled: true }) };

export const DisabledOption: Story = {
    render: () => ({
        components: { RadioGroup, FormField },
        setup: () => ({ value: ref('door'), options: [...options.slice(0, 2), { ...options[2], disabled: true }] }),
        template: '<div class="w-(--layout-field)"><FormField label="Спосіб доставки" layout="group"><RadioGroup v-model="value" :options="options" /></FormField></div>',
    }),
};

export const Error: Story = { render: story(null, { required: true, error: 'Виберіть спосіб доставки.' }) };
