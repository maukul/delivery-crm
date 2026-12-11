import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import { narrow, openNarrowMenu, screenViewports, wide } from '../../../../.storybook/helpers/screens';
import { page } from '../../../../.storybook/mocks/inertia';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import AdminPage from '../../components/templates/AdminPage.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import { setSidebarCollapsed, sidebarCollapsed } from '../../lib/sidebar';
import type { Breadcrumb, MenuGroup, MenuItem, MenuSection } from '../../types';

const meta: Meta = {
    title: 'Screens/Shell',
    parameters: { layout: 'fullscreen', ...screenViewports },
};

export default meta;

type Story = StoryObj;

/**
 * The way from home to the active menu item: home, its section, its group and the item itself.
 */
function trailToActive(sections: MenuSection[]): Breadcrumb[] {
    for (const section of sections) {
        for (const entry of section.entries) {
            const items: MenuItem[] = entry.type === 'group' ? (entry as MenuGroup).items : [entry as MenuItem];
            const active = items.find((item) => item.active);

            if (active !== undefined) {
                const group = entry.type === 'group' ? [{ label: entry.label, url: null }] : [];

                return [{ label: sections[0].entries[0].label, url: '/admin' }, { label: section.label, url: null }, ...group, { label: active.label, url: active.url }];
            }
        }
    }

    return [];
}

/**
 * A page of the active menu item in the frame, with the longest menu names and product name.
 * The page address is the item's, as in the app, so the trail ends with the item once.
 */
function shell(collapsed = false) {
    return () => ({
        components: { AdminLayout, AdminPage, EmptyState },
        setup: () => {
            useLongShellTexts();

            if (collapsed) {
                const wasCollapsed = sidebarCollapsed.value;

                setSidebarCollapsed(true);
                onBeforeUnmount(() => setSidebarCollapsed(wasCollapsed));
            }

            const trail = computed(() => trailToActive(page.props.menu as MenuSection[]));
            const previous = { breadcrumbs: page.props.breadcrumbs, url: page.url };

            watchEffect(() => {
                page.props.breadcrumbs = trail.value;
                page.url = trail.value.at(-1)?.url ?? previous.url;
            });
            onBeforeUnmount(() => {
                page.props.breadcrumbs = previous.breadcrumbs;
                page.url = previous.url;
            });

            return { title: computed(() => trail.value.at(-1)?.label ?? '') };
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
