import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Button from './Button.vue';
import EmptyState from './EmptyState.vue';

const meta: Meta<typeof EmptyState> = {
    title: 'Components/EmptyState',
    component: EmptyState,
};

export default meta;

type Story = StoryObj<typeof EmptyState>;

export const WithAction: Story = {
    render: () => ({
        components: { EmptyState, Button },
        template: `
            <EmptyState icon="search" title="Нічого не знайдено" description="Немає записів, назва яких містить «киї». Змініть запит або скиньте пошук.">
                <template #action><Button>Скинути пошук</Button></template>
            </EmptyState>
        `,
    }),
};

export const WithoutAction: Story = {
    args: { icon: 'trash-2', title: 'Кошик порожній', description: 'Тут з’являться записи, перенесені в кошик.' },
};
