<script setup lang="ts" generic="TRow extends ListRow">
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useOtherLocalesHint } from '../../composables/useOtherLocalesHint';
import { useRecordAction } from '../../composables/useRecordAction';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import ActionMenu, { type ActionMenuItem } from '../ui/ActionMenu.vue';
import Button from '../ui/Button.vue';
import DataTable, { type DataColumn, type TableSort } from '../ui/DataTable.vue';
import Dialog from '../ui/Dialog.vue';
import EmptyState from '../ui/EmptyState.vue';
import FilterPanel from '../ui/FilterPanel.vue';
import type { IconName } from '../ui/icons';
import type { PageAction } from '../ui/PageHeader.vue';
import Pagination from '../ui/Pagination.vue';
import SearchField from '../ui/SearchField.vue';
import AdminPage from './AdminPage.vue';

export type ListRow = Record<string, unknown> & { id: number | string };

/**
 * An action in a row: a page to open, or an event for the page to handle.
 */
export type ListRowAction = {
    key: string;
    label: string;
    icon: IconName;
    href?: string;
    /**
     * Shown in the error colour, last in the action menu.
     */
    danger?: boolean;
    /**
     * Move the record to the trash after a confirmation that names it.
     */
    moveToTrash?: { url: string; title: string };
};

export type ListPage<TRow> = {
    data: TRow[];
    current_page: number;
    per_page: number;
    total: number;
};

/**
 * More row actions than this go into the action menu.
 */
const MAX_ROW_BUTTONS = 2;

const props = withDefaults(
    defineProps<{
        title: string;
        /**
         * The form of a new record; none hides «Create».
         */
        createUrl?: string | null;
        /**
         * The trash of the section; none hides the way to it.
         */
        trashUrl?: string | null;
        columns: DataColumn[];
        items: ListPage<TRow>;
        /**
         * Actions the staff member may take on a row, in the order shown.
         */
        rowActions?: (row: TRow) => ListRowAction[];
        /**
         * The search the shown records match; empty when there is none.
         */
        search: string;
        /**
         * Matches of the search in the other interface languages.
         */
        otherLocaleCounts?: Partial<Record<Locale, number>>;
        sort?: TableSort | null;
        /**
         * Filters in effect, without the search by name.
         */
        activeFilterCount?: number;
        /**
         * A newer list is on its way.
         */
        loading?: boolean;
        /**
         * What an empty section holds, under «No records yet».
         */
        emptyDescription?: string;
    }>(),
    {
        createUrl: null,
        trashUrl: null,
        rowActions: () => [],
        otherLocaleCounts: () => ({}),
        sort: null,
        activeFilterCount: 0,
        loading: false,
        emptyDescription: undefined,
    },
);

/**
 * The query typed in the search field.
 */
const query = defineModel<string>('query', { default: '' });

const emit = defineEmits<{
    /**
     * Show the records that match this query, from the first page.
     */
    search: [query: string];
    page: [page: number];
    sort: [sort: TableSort | null];
    /**
     * Apply the filters as the fields have them, from the first page.
     */
    applyFilters: [];
    /**
     * Clear the filters, from the first page.
     */
    resetFilters: [];
    /**
     * Clear the search and the filters, from the first page.
     */
    resetAll: [];
    /**
     * A row action without an address.
     */
    action: [key: string, row: TRow];
}>();

defineSlots<{
    /**
     * Filter fields; without them the list has no filter panel.
     */
    filters?: () => unknown;
    /**
     * Content of a cell; the value as text by default.
     */
    cell?: (props: { column: DataColumn; row: TRow; value: unknown }) => unknown;
}>();

const { t } = useTrans();

const primaryAction = computed<PageAction | undefined>(() =>
    props.createUrl ? { key: 'create', label: t('ui.list.create'), icon: 'plus', href: props.createUrl } : undefined,
);

const headerActions = computed<PageAction[]>(() =>
    props.trashUrl ? [{ key: 'trash', label: t('ui.list.trash'), icon: 'trash-2', href: props.trashUrl }] : [],
);

const otherLocalesHint = useOtherLocalesHint(() => props.otherLocaleCounts);

const hasRowActions = computed<boolean>(() => props.items.data.some((row) => props.rowActions(row).length > 0));

/**
 * The list shows everything: no search and no filters.
 */
const unfiltered = computed<boolean>(() => props.search.trim() === '' && props.activeFilterCount === 0);

function menuItems(row: TRow): ActionMenuItem[] {
    const actions = props.rowActions(row);
    const firstDanger = actions.findIndex((action) => action.danger);

    return actions.map(({ key, label, icon, danger }, index) => ({ key, label, icon, danger, separated: index > 0 && index === firstDanger }));
}

const { target, open, processing, restoreFocus, ask, confirm } = useRecordAction();

/**
 * Run an action without an address: a confirmed move to the trash, or an event for the page.
 * `control` is the row control focus returns to, the action button or the action menu.
 */
function run(action: ListRowAction, row: TRow, control: string, trigger: HTMLElement | null): void {
    if (action.moveToTrash) {
        ask({ id: row.id, title: action.moveToTrash.title, url: action.moveToTrash.url, method: 'delete', action: control, trigger });

        return;
    }

    emit('action', action.key, row);
}

function press(action: ListRowAction, row: TRow, event: MouseEvent): void {
    if (!action.href) {
        run(action, row, action.key, event.currentTarget as HTMLElement);
    }
}

function selectFromMenu(key: string, row: TRow): void {
    const action = props.rowActions(row).find((candidate) => candidate.key === key);

    if (action?.href) {
        router.visit(action.href);

        return;
    }

    if (action) {
        const menuButton = document.querySelector<HTMLElement>(`#content [data-row-id="${CSS.escape(String(row.id))}"] [data-action="more"]`);

        run(action, row, 'more', menuButton);
    }
}

function resetAll(): void {
    query.value = '';
    emit('resetAll');
}
</script>

<template>
    <AdminPage :title="title" :primary-action="primaryAction" :actions="headerActions">
        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-2">
                <SearchField v-model="query" @search="(value) => emit('search', value)" />
                <p v-if="otherLocalesHint" class="text-body text-text-muted" data-other-locales>{{ otherLocalesHint }}</p>
            </div>
            <FilterPanel v-if="$slots.filters" :active-count="activeFilterCount" @apply="emit('applyFilters')" @reset="emit('resetFilters')">
                <slot name="filters" />
            </FilterPanel>
            <DataTable :columns="columns" :rows="items.data" :label="title" :sort="sort" :loading="loading" @sort="(next) => emit('sort', next)">
                <template v-if="$slots.cell" #cell="cell">
                    <slot name="cell" v-bind="cell" />
                </template>
                <template v-if="hasRowActions" #actions="{ row }">
                    <ActionMenu
                        v-if="rowActions(row).length > MAX_ROW_BUTTONS"
                        size="compact"
                        :items="menuItems(row)"
                        data-action="more"
                        @select="(key) => selectFromMenu(key, row)"
                    />
                    <template v-else>
                        <Button
                            v-for="action in rowActions(row)"
                            :key="action.key"
                            variant="quiet"
                            size="compact"
                            :icon="action.icon"
                            :label="action.label"
                            :href="action.href"
                            :data-action="action.key"
                            @click="(event: MouseEvent) => press(action, row, event)"
                        />
                    </template>
                </template>
                <template #empty>
                    <EmptyState v-if="unfiltered" icon="file-text" :title="t('ui.list.empty.title')" :description="emptyDescription ?? t('ui.list.empty.description')">
                        <template v-if="createUrl" #action>
                            <Button variant="primary" icon="plus" :href="createUrl" data-action="create-empty">{{ t('ui.list.create') }}</Button>
                        </template>
                    </EmptyState>
                    <EmptyState v-else icon="search" :title="t('ui.list.nothingFound.title')" :description="t('ui.list.nothingFound.description')">
                        <template #action>
                            <Button data-action="reset-all" @click="resetAll">{{ t('ui.list.nothingFound.reset') }}</Button>
                        </template>
                    </EmptyState>
                </template>
            </DataTable>
            <Pagination :page="items.current_page" :per-page="items.per_page" :total="items.total" @change="(page) => emit('page', page)" />
        </div>
        <Dialog
            v-model:open="open"
            variant="confirm"
            :title="t('ui.dialogs.moveToTrash.title')"
            :description="t('ui.dialogs.moveToTrash.description', { title: target?.title ?? '' })"
            :confirm-label="t('ui.dialogs.moveToTrash.confirm')"
            :processing-label="t('ui.dialogs.moveToTrash.processing')"
            :processing="processing"
            :restore-focus="restoreFocus"
            @confirm="confirm"
        />
    </AdminPage>
</template>
