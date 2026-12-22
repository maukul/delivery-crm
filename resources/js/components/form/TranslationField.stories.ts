import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import TranslationField from './TranslationField.vue';

type Values = Partial<Record<'uk' | 'ru' | 'en', string>>;

function story(value: Values, props: Record<string, unknown> = {}) {
    return () => ({
        components: { TranslationField },
        setup: () => ({ value: ref(value), props: { name: 'name', label: 'Назва', required: ['uk', 'en'], ...props } }),
        template: '<div class="w-(--layout-dialog-sm)"><TranslationField v-bind="props" v-model="value" /></div>',
    });
}

const meta: Meta<typeof TranslationField> = {
    title: 'Form/TranslationField',
    component: TranslationField,
};

export default meta;

type Story = StoryObj<typeof TranslationField>;

export const Empty: Story = { render: story({}) };

export const Filled: Story = { render: story({ uk: 'Київ', ru: 'Киев', en: 'Kyiv' }) };

export const Hint: Story = { render: story({ uk: 'вул.' }, { label: 'Коротка назва', hint: 'Як тип стоїть перед назвою вулиці.', required: ['uk'] }) };

export const WithErrors: Story = {
    render: story(
        { uk: 'Київ', ru: '' },
        { errors: { 'name.ru': 'Поле «Назва (російська)» обов’язкове.', 'name.en': 'Поле «Назва (англійська)» обов’язкове.' }, required: ['uk', 'ru', 'en'] },
    ),
};

export const Counter: Story = { render: story({ uk: 'Київ'.padEnd(210, ' і область') }, { maxLength: 255 }) };

export const OverLimit: Story = { render: story({ uk: 'Київ'.padEnd(260, ' і область') }, { maxLength: 255 }) };

export const Multiline: Story = {
    render: story({ uk: 'Відділення приймає посилки до 30 кг.\nПрацює без вихідних.' }, { name: 'description', label: 'Опис', multiline: true, required: ['uk'] }),
};
