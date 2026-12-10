import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { page } from '../../../../.storybook/mocks/inertia';
import TrashTemplate, { type TrashPage, type TrashRow } from './TrashTemplate.vue';

const names = ['Київ', 'Львів', 'Одеса', 'Харків', 'Дніпро', 'Запоріжжя', 'Вінниця', 'Полтава'];

function rows(count: number): TrashRow[] {
    return Array.from({ length: count }, (_, index) => ({
        id: index + 1,
        title: names[index % names.length],
        deleted_at: `2026-12-03T${String(12 - (index % 10)).padStart(2, '0')}:05:00+00:00`,
        restoreUrl: `/admin/cities/trash/${index + 1}/restore`,
        forceDeleteUrl: `/admin/cities/trash/${index + 1}`,
    }));
}

function trashPage(data: TrashRow[], total = data.length, currentPage = 1): TrashPage {
    return { data, current_page: currentPage, per_page: 25, total };
}

const meta: Meta<typeof TrashTemplate> = {
    title: 'Templates/TrashTemplate',
    component: TrashTemplate,
    args: {
        title: 'Кошик: Міста',
        listUrl: '/admin/cities',
        search: '',
        query: '',
        abilities: { restore: true, forceDelete: true },
    },
    beforeEach: () => {
        const breadcrumbs = page.props.breadcrumbs;

        page.props.breadcrumbs = [
            { label: 'Головна', url: '/admin' },
            { label: 'Довідники', url: null },
            { label: 'Міста', url: '/admin/cities' },
        ];

        return () => {
            page.props.breadcrumbs = breadcrumbs;
        };
    },
};

export default meta;

type Story = StoryObj<typeof TrashTemplate>;

/**
 * A full page of deleted records out of 30, newest first.
 */
export const Default: Story = {
    args: { items: trashPage(rows(25), 30) },
};

/**
 * A newer list is on its way after a search.
 */
export const Loading: Story = {
    args: { items: trashPage(rows(3)), search: 'киї', query: 'київ', loading: true },
};

export const Empty: Story = {
    args: { items: trashPage([]) },
};

/**
 * A search without matches offers to reset it and names the languages that have them.
 */
export const NothingFound: Story = {
    args: {
        items: trashPage([]),
        search: 'кир',
        query: 'кир',
        otherLocaleCounts: { ru: 1, en: 3 },
    },
};

/**
 * Matches in the interface language and in one other language.
 */
export const OtherLocales: Story = {
    args: {
        items: trashPage(rows(1)),
        search: 'киї',
        query: 'киї',
        otherLocaleCounts: { ru: 0, en: 2 },
    },
};

/**
 * Only the actions the staff member may take: here, restore without a permanent delete.
 */
export const RestoreOnly: Story = {
    args: { items: trashPage(rows(3)), abilities: { restore: true, forceDelete: false } },
};

/**
 * Restore asks first and names the record.
 */
export const RestoreDialog: Story = {
    args: { items: trashPage(rows(3)) },
    play: ({ canvasElement }) => {
        canvasElement.querySelector<HTMLElement>('[data-action="restore"]')?.click();
    },
};

/**
 * A permanent delete is an irreversible action with a dangerous button.
 */
export const ForceDeleteDialog: Story = {
    args: { items: trashPage(rows(3)) },
    play: ({ canvasElement }) => {
        canvasElement.querySelector<HTMLElement>('[data-action="forceDelete"]')?.click();
    },
};
