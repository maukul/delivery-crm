import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Breadcrumbs, { type Breadcrumb } from './Breadcrumbs.vue';

const trash: Breadcrumb[] = [
    { label: 'Головна', url: '/admin' },
    { label: 'Довідники' },
    { label: 'Країни', url: '/admin/countries' },
    { label: 'Кошик' },
];

const meta: Meta<typeof Breadcrumbs> = {
    title: 'Components/Breadcrumbs',
    component: Breadcrumbs,
    args: { items: trash },
};

export default meta;

type Story = StoryObj<typeof Breadcrumbs>;

export const Default: Story = { globals: { viewport: { value: undefined } } };

/**
 * Below 1280 px the middle levels fold into «…».
 */
export const Collapsed: Story = { globals: { viewport: { value: 'tablet', isRotated: false } } };

export const LongLabels: Story = {
    args: {
        items: [
            { label: 'Головна', url: '/admin' },
            { label: 'Налаштування доставки' },
            { label: 'Категорії статусів відправлень', url: '/admin/status-categories' },
            { label: 'Редагування: Очікує митного оформлення в пункті призначення' },
        ],
    },
};
