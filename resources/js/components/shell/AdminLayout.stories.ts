import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed, onBeforeUnmount } from 'vue';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import { page } from '../../../../.storybook/mocks/inertia';
import { setSidebarCollapsed } from '../../lib/sidebar';
import type { MenuSection } from '../../types';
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

const longPage = `
    <AdminLayout>
        <h1 class="text-page-title text-text">{{ title }}</h1>
        <EmptyState icon="house" :title="title" description="—" />
    </AdminLayout>
`;

/**
 * The longest menu names and product name of the language picked in the toolbar.
 */
export const LongTexts: Story = {
    render: () => ({
        components: { AdminLayout, EmptyState },
        setup: () => {
            useLongShellTexts();

            return { title: computed(() => (page.props.menu as MenuSection[])[1]?.label ?? '') };
        },
        template: longPage,
    }),
};

/**
 * The same texts with the menu collapsed to icons.
 */
export const LongTextsCollapsed: Story = {
    render: () => ({
        components: { AdminLayout, EmptyState },
        setup: () => {
            useLongShellTexts();
            setSidebarCollapsed(true);
            onBeforeUnmount(() => setSidebarCollapsed(false));

            return { title: computed(() => (page.props.menu as MenuSection[])[1]?.label ?? '') };
        },
        template: longPage,
    }),
};

/**
 * At 768 px the menu opens over the content, always in full.
 */
export const Narrow: Story = {
    parameters: {
        viewport: { options: { narrow: { name: '768 px', styles: { width: '768px', height: '1024px' }, type: 'tablet' } } },
    },
    globals: { viewport: { value: 'narrow', isRotated: false } },
    render: () => ({
        components: { AdminLayout, EmptyState },
        setup: () => {
            useLongShellTexts();

            return { title: computed(() => (page.props.menu as MenuSection[])[1]?.label ?? '') };
        },
        template: longPage,
    }),
    play: async ({ canvasElement }) => {
        canvasElement.ownerDocument.querySelector<HTMLElement>('[aria-controls="main-menu"]')?.click();
    },
};
