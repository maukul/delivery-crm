import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { page } from '../../../../.storybook/mocks/inertia';
import AdminPage from './AdminPage.vue';

const meta: Meta<typeof AdminPage> = {
    title: 'Templates/AdminPage',
    component: AdminPage,
};

export default meta;

type Story = StoryObj<typeof AdminPage>;

/**
 * Home: a title without breadcrumbs.
 */
export const Default: Story = {
    args: { title: 'Головна' },
};

/**
 * A page nested in a menu item adds its own level after the menu path.
 */
export const WithBreadcrumbs: Story = {
    args: { title: 'Кошик: Країни', breadcrumbs: [{ label: 'Кошик' }] },
    beforeEach: () => {
        const breadcrumbs = page.props.breadcrumbs;

        page.props.breadcrumbs = [
            { label: 'Головна', url: '/admin' },
            { label: 'Довідники', url: null },
            { label: 'Країни', url: '/admin/countries' },
        ];

        return () => {
            page.props.breadcrumbs = breadcrumbs;
        };
    },
};

/**
 * The main action and up to two more as buttons.
 */
export const WithActions: Story = {
    args: {
        title: 'Країни',
        primaryAction: { key: 'create', label: 'Створити', icon: 'plus' },
        actions: [
            { key: 'trash', label: 'Кошик', icon: 'trash-2' },
            { key: 'print', label: 'Друк', icon: 'printer' },
        ],
    },
};
