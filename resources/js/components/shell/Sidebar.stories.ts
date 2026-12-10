import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { page } from '../../../../.storybook/mocks/inertia';
import type { MenuItem, MenuSection } from '../../types';
import Sidebar from './Sidebar.vue';

const meta: Meta<typeof Sidebar> = {
    title: 'Shell/Sidebar',
    component: Sidebar,
    render: () => ({
        components: { Sidebar },
        template: '<nav class="w-(--layout-sidebar) border-r border-border bg-surface p-2"><Sidebar /></nav>',
    }),
};

export default meta;

type Story = StoryObj<typeof Sidebar>;

function item(key: string, label: string, icon: MenuItem['icon'], active = false): MenuItem {
    return { type: 'item', key, label, icon, url: `/admin/${key}`, active };
}

function menu(options: { cityActive?: boolean; longLabels?: boolean } = {}): MenuSection[] {
    const long = options.longLabels ? ' — довідник для всіх депо й регіональних складів' : '';

    return [
        { key: 'main', label: 'Основне', entries: [{ ...item('home', 'Головна', 'house', !options.cityActive), url: '/admin' }] },
        {
            key: 'dictionaries',
            label: `Довідники${long}`,
            entries: [
                item('countries', `Країни${long}`, 'globe'),
                {
                    type: 'group',
                    key: 'places',
                    label: `Місця${long}`,
                    icon: 'list-checks',
                    active: Boolean(options.cityActive),
                    expanded: Boolean(options.cityActive),
                    items: [item('cities', `Міста${long}`, 'flag', options.cityActive), item('streets', 'Вулиці', 'signpost')],
                },
                item('warehouses', 'Депо', 'warehouse'),
            ],
        },
    ];
}

/**
 * Show the story with this menu, then put the shared props back.
 */
function withMenu(sections: MenuSection[]): () => () => void {
    return () => {
        const previous = page.props.menu;

        page.props.menu = sections;

        return () => {
            page.props.menu = previous;
        };
    };
}

/**
 * Home is the current page; groups are closed.
 */
export const Default: Story = { beforeEach: withMenu(menu()) };

/**
 * The current page is in a group, which opens by itself.
 */
export const ActiveInGroup: Story = { beforeEach: withMenu(menu({ cityActive: true })) };

/**
 * Names that do not fit end with an ellipsis.
 */
export const LongLabels: Story = { beforeEach: withMenu(menu({ cityActive: true, longLabels: true })) };

/**
 * Collapsed to icons: names in tooltips, group items in a flyout.
 */
export const Collapsed: Story = {
    beforeEach: withMenu(menu({ cityActive: true })),
    render: () => ({
        components: { Sidebar },
        template: '<nav class="w-[calc(var(--layout-sidebar-collapsed)+1px)] border-r border-border bg-surface p-2"><Sidebar collapsed /></nav>',
    }),
};
