import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import StringListField from './StringListField.vue';

function story(lines: string[], props: Record<string, unknown> = {}) {
    return () => ({
        components: { StringListField },
        setup: () => ({
            lines: ref(lines),
            props: { name: 'aliases', label: 'Альтернативні назви', hint: 'Старі й інші написання, за якими теж шукають.', max: 20, ...props },
        }),
        template: '<div class="w-(--layout-field)"><StringListField v-bind="props" v-model="lines" /></div>',
    });
}

const meta: Meta<typeof StringListField> = { title: 'Form/StringListField', component: StringListField };

export default meta;

type Story = StoryObj<typeof StringListField>;

export const Empty: Story = { render: story([]) };

export const Filled: Story = { render: story(['Днепр', 'Днепропетровск', 'Катеринослав']) };

export const WithErrors: Story = {
    render: story(['Днепр', 'Д'.repeat(256)], {
        errors: { 'aliases.1': 'Поле «Альтернативна назва» має бути не довше за 255 символів.' },
    }),
};

export const AtLimit: Story = { render: story(['Днепр', 'Днепропетровск', 'Катеринослав'], { max: 3 }) };

export const Disabled: Story = { render: story(['Днепр', 'Днепропетровск'], { disabled: true }) };
