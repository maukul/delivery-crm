<script setup lang="ts" generic="TRow extends Record<string, unknown>">
import { rowSortingFeature, tableFeatures, useTable, type ColumnDef, type SortingState } from '@tanstack/vue-table';
import { computed, useSlots } from 'vue';
import { orDash } from '../../lib/format';
import { useTrans } from '../../lib/i18n';
import Icon from './Icon.vue';
import type { IconName } from './icons';

export type DataColumn = {
    key: string;
    label: string;
    /**
     * The page allows sorting by this column.
     */
    sortable?: boolean;
    /**
     * Numbers go to the end of the cell.
     */
    align?: 'start' | 'end';
    /**
     * Codes and numbers such as an AWB number, in the monospace type level.
     */
    mono?: boolean;
};

export type TableSort = {
    key: string;
    direction: 'asc' | 'desc';
};

/**
 * Most placeholder rows shown while loading.
 */
const MAX_SKELETON_ROWS = 8;

const props = withDefaults(
    defineProps<{
        columns: DataColumn[];
        rows: TRow[];
        /**
         * Accessible name of the table and of its scroll area.
         */
        label: string;
        rowKey?: string;
        /**
         * Current order; none means the default order of the section.
         */
        sort?: TableSort | null;
        loading?: boolean;
        selectedKeys?: Array<string | number>;
    }>(),
    { rowKey: 'id', sort: null, loading: false, selectedKeys: () => [] },
);

const emit = defineEmits<{
    /**
     * The next order after a click on a sortable header: ascending, descending, then none.
     */
    sort: [sort: TableSort | null];
}>();

defineSlots<{
    /**
     * Content of a cell; the value as text by default.
     */
    cell?: (props: { column: DataColumn; row: TRow; value: unknown }) => unknown;
    /**
     * Row actions, kept on the right while the table scrolls.
     */
    actions?: (props: { row: TRow }) => unknown;
    /**
     * Shown instead of rows when there are none: an empty or nothing-found state.
     */
    empty?: () => unknown;
}>();

const { t } = useTrans();

const features = tableFeatures({ rowSortingFeature });

const sorting = computed<SortingState>(() => (props.sort ? [{ id: props.sort.key, desc: props.sort.direction === 'desc' }] : []));

const columnDefs = computed<ColumnDef<typeof features, TRow>[]>(() =>
    props.columns.map((column) => ({
        id: column.key,
        accessorFn: (row: TRow) => row[column.key],
        header: column.label,
        enableSorting: column.sortable === true,
    })),
);

const table = useTable({
    features,
    columns: columnDefs,
    data: computed(() => props.rows),
    state: computed(() => ({ sorting: sorting.value })),
    manualSorting: true,
    getRowId: (row: TRow) => String(row[props.rowKey]),
});

const columnsByKey = computed<Map<string, DataColumn>>(() => new Map(props.columns.map((column) => [column.key, column])));

const slots = useSlots();

const hasActions = computed<boolean>(() => Boolean(slots.actions));

const skeletonRows = computed<number>(() => Math.min(Math.max(props.rows.length, 3), MAX_SKELETON_ROWS));

function directionOf(column: DataColumn): 'asc' | 'desc' | null {
    return props.sort?.key === column.key ? props.sort.direction : null;
}

function ariaSort(column: DataColumn): 'ascending' | 'descending' | 'none' | undefined {
    if (!column.sortable) {
        return undefined;
    }

    const direction = directionOf(column);

    return direction === 'asc' ? 'ascending' : direction === 'desc' ? 'descending' : 'none';
}

function sortIcon(column: DataColumn): IconName {
    const direction = directionOf(column);

    return direction === 'asc' ? 'arrow-up' : direction === 'desc' ? 'arrow-down' : 'chevrons-up-down';
}

function toggleSort(column: DataColumn): void {
    const direction = directionOf(column);

    if (direction === null) {
        emit('sort', { key: column.key, direction: 'asc' });
    } else if (direction === 'asc') {
        emit('sort', { key: column.key, direction: 'desc' });
    } else {
        emit('sort', null);
    }
}

function cellClasses(column: DataColumn | undefined): string[] {
    return [column?.align === 'end' ? 'text-end tabular-nums' : 'text-start', column?.mono ? 'font-mono text-mono' : ''];
}

function isSelected(row: TRow): boolean {
    return props.selectedKeys.includes(row[props.rowKey] as string | number);
}

function display(value: unknown): string {
    return orDash(value === null || value === undefined ? value : String(value));
}
</script>

<template>
    <div role="region" :aria-label="label" tabindex="0" class="focus-ring overflow-x-auto">
        <table class="w-full border-collapse text-body text-text" :aria-busy="loading ? 'true' : undefined">
            <caption class="sr-only">{{ label }}</caption>
            <thead class="bg-surface-muted">
                <tr v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id" class="border-b border-border">
                    <th
                        v-for="header in headerGroup.headers"
                        :key="header.id"
                        scope="col"
                        :aria-sort="ariaSort(columnsByKey.get(header.column.id)!)"
                        class="h-8 px-3 text-caption whitespace-nowrap text-text-muted"
                        :class="cellClasses(columnsByKey.get(header.column.id))"
                    >
                        <button
                            v-if="columnsByKey.get(header.column.id)?.sortable"
                            type="button"
                            class="focus-ring-inset inline-flex h-8 max-w-full items-center gap-1 rounded-xs hover:text-text"
                            :class="columnsByKey.get(header.column.id)?.align === 'end' ? 'flex-row-reverse' : ''"
                            @click="toggleSort(columnsByKey.get(header.column.id)!)"
                        >
                            <span class="truncate">{{ columnsByKey.get(header.column.id)?.label }}</span>
                            <Icon :name="sortIcon(columnsByKey.get(header.column.id)!)" />
                        </button>
                        <span v-else class="block truncate">{{ columnsByKey.get(header.column.id)?.label }}</span>
                    </th>
                    <th v-if="hasActions" scope="col" class="sticky right-0 h-8 w-px bg-surface-muted px-3">
                        <span class="sr-only">{{ t('ui.table.actions') }}</span>
                    </th>
                </tr>
            </thead>
            <tbody v-if="loading">
                <tr v-for="line in skeletonRows" :key="line" class="h-8 border-b border-border" aria-hidden="true">
                    <td v-for="column in columns" :key="column.key" class="px-3">
                        <span class="block h-3 animate-pulse rounded-xs bg-surface-muted motion-reduce:animate-none" />
                    </td>
                    <td v-if="hasActions" class="sticky right-0 bg-surface px-3" />
                </tr>
            </tbody>
            <tbody v-else-if="rows.length === 0">
                <tr>
                    <td :colspan="columns.length + (hasActions ? 1 : 0)">
                        <slot name="empty" />
                    </td>
                </tr>
            </tbody>
            <tbody v-else>
                <tr
                    v-for="row in table.getRowModel().rows"
                    :key="row.id"
                    :data-row-id="row.id"
                    :data-state="isSelected(row.original) ? 'selected' : undefined"
                    class="group h-8 border-b border-border hover:bg-surface-hover data-[state=selected]:bg-row-selected data-[state=selected]:shadow-[inset_var(--border-strong)_0_0_0_var(--color-primary)]"
                >
                    <td
                        v-for="cell in row.getAllCells()"
                        :key="cell.id"
                        class="px-3 whitespace-nowrap"
                        :class="cellClasses(columnsByKey.get(cell.column.id))"
                    >
                        <slot name="cell" :column="columnsByKey.get(cell.column.id)!" :row="row.original" :value="cell.getValue()">
                            {{ display(cell.getValue()) }}
                        </slot>
                    </td>
                    <td
                        v-if="hasActions"
                        class="sticky right-0 bg-surface px-3 group-hover:bg-surface-hover group-data-[state=selected]:bg-row-selected"
                    >
                        <div class="flex items-center justify-end gap-1">
                            <slot name="actions" :row="row.original" />
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <span v-if="loading" role="status" class="sr-only">{{ t('ui.common.loading') }}</span>
    </div>
</template>
