import type { Meta, StoryObj } from '@storybook/vue3-vite';
import EmptyState from '../ui/EmptyState.vue';
import AdminLayout from './AdminLayout.vue';

const meta: Meta<typeof AdminLayout> = {
    title: 'Shell/AdminLayout',
    component: AdminLayout,
    parameters: { layout: 'fullscreen' },
};

export default meta;

type Story = StoryObj<typeof AdminLayout>;

/**
 * The frame around every admin page: top bar, menu, content and footer.
 */
export const Default: Story = {
    render: () => ({
        components: { AdminLayout, EmptyState },
        template: `
            <AdminLayout>
                <h1 class="text-page-title text-text">Головна</h1>
                <EmptyState icon="house" title="Розділи — у меню" description="Виберіть розділ у меню ліворуч, щоб почати роботу." />
            </AdminLayout>
        `,
    }),
};
