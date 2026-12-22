import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import type { PostalCodeRow } from './postal-codes';
import PostalCodesField from './PostalCodesField.vue';

function story(codes: PostalCodeRow[], props: Record<string, unknown> = {}) {
    return () => ({
        components: { PostalCodesField },
        setup: () => ({ codes: ref(codes), props: { name: 'postal_codes', label: 'Поштові індекси', max: 50, ...props } }),
        template: '<div class="w-(--layout-field)"><PostalCodesField v-bind="props" v-model="codes" /></div>',
    });
}

const meta: Meta<typeof PostalCodesField> = { title: 'Form/PostalCodesField', component: PostalCodesField };

export default meta;

type Story = StoryObj<typeof PostalCodesField>;

export const Empty: Story = { render: story([]) };

export const Filled: Story = {
    render: story([
        { code: '07400', primary: false },
        { code: '07401', primary: true },
        { code: '07402', primary: false },
    ]),
};

export const WithErrors: Story = {
    render: story(
        [
            { code: '07400', primary: true },
            { code: '0740', primary: false },
        ],
        { errors: { 'postal_codes.1.code': 'Поштовий індекс України — 5 цифр.' } },
    ),
};

export const AtLimit: Story = {
    render: story(
        [
            { code: '07400', primary: true },
            { code: '07401', primary: false },
        ],
        { max: 2 },
    ),
};

export const Disabled: Story = {
    render: story(
        [
            { code: '07400', primary: true },
            { code: '07401', primary: false },
        ],
        { disabled: true },
    ),
};
