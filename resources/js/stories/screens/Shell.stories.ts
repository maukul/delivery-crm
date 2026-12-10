import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed, onBeforeUnmount } from 'vue';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import { narrow, openNarrowMenu, screenViewports, wide } from '../../../../.storybook/helpers/screens';
import { page } from '../../../../.storybook/mocks/inertia';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import AdminPage from '../../components/templates/AdminPage.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import { setSidebarCollapsed } from '../../lib/sidebar';
import type { MenuSection } from '../../types';

const meta: Meta = {
    title: 'Screens/Shell',
    parameters: { layout: 'fullscreen', ...screenViewports },
};

export default meta;

type Story = StoryObj;

/**
 * A page of the active menu item in the frame, with the longest menu names and product name.
 */
function shell(collapsed = false) {
    return () => ({
        components: { AdminLayout, AdminPage, EmptyState },
        setup: () => {
            useLongShellTexts();

            if (collapsed) {
                setSidebarCollapsed(true);
                onBeforeUnmount(() => setSidebarCollapsed(false));
            }

            const sections = computed(() => page.props.menu as MenuSection[]);

            return { title: computed(() => sections.value[1]?.label ?? '') };
        },
        template: `
            <AdminLayout>
                <AdminPage :title="title">
                    <EmptyState icon="list-checks" :title="title" description="—" />
                </AdminPage>
            </AdminLayout>
        `,
    });
}

export const Expanded: Story = { globals: wide, render: shell() };

export const Collapsed: Story = { globals: wide, render: shell(true) };

/**
 * At 768 px the menu opens over the content.
 */
export const NarrowMenuOpen: Story = { globals: narrow, render: shell(), play: openNarrowMenu };

export const NarrowMenuClosed: Story = { globals: narrow, render: shell() };
