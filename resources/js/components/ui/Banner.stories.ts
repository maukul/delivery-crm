import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Banner from './Banner.vue';
import Button from './Button.vue';

const meta: Meta<typeof Banner> = {
    title: 'Components/Banner',
    component: Banner,
    render: (args) => ({
        components: { Banner },
        setup: () => ({ args }),
        template: '<div class="w-(--layout-dialog-md)"><Banner v-bind="args">Курс валют оновлено вчора о 18:00. Суми можуть відрізнятися.</Banner></div>',
    }),
};

export default meta;

type Story = StoryObj<typeof Banner>;

export const Warning: Story = { args: { tone: 'warning' } };

export const Error: Story = {
    args: { tone: 'error', title: 'Не вдалося завантажити записи' },
    render: (args) => ({
        components: { Banner, Button },
        setup: () => ({ args }),
        template: `
            <div class="w-(--layout-dialog-md)">
                <Banner v-bind="args">
                    Перевірте з’єднання з мережею й повторіть спробу.
                    <template #action><Button size="compact">Повторити</Button></template>
                </Banner>
            </div>
        `,
    }),
};

export const Info: Story = { args: { tone: 'info', title: 'Режим перегляду' } };

export const Dismissible: Story = { args: { tone: 'info', dismissible: true } };
