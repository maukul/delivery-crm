import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Button from './Button.vue';
import DataTable, { type DataColumn, type TableSort } from './DataTable.vue';
import EmptyState from './EmptyState.vue';
import Formatted from './Formatted.vue';

type Country = Record<string, unknown> & { id: number; name: string; code: string; area: string | null; deletedAt: string };

const columns: DataColumn[] = [
    { key: 'name', label: 'Назва', sortable: true },
    { key: 'code', label: 'Код', mono: true },
    { key: 'area', label: 'Площа, км²', sortable: true, align: 'end' },
    { key: 'deletedAt', label: 'Дата видалення' },
];

const rows: Country[] = [
    { id: 1, name: 'Україна', code: 'UA', area: '603628.000', deletedAt: '2026-12-03T12:05:00Z' },
    { id: 2, name: 'Польща', code: 'PL', area: '312696.000', deletedAt: '2026-12-02T08:30:00Z' },
    { id: 3, name: 'Молдова', code: 'MD', area: null, deletedAt: '2026-11-28T17:45:00Z' },
];

type StoryOptions = {
    rows?: Country[];
    sort?: TableSort | null;
    loading?: boolean;
    selectedKeys?: number[];
    columns?: DataColumn[];
    empty?: 'empty' | 'nothingFound';
};

function story(options: StoryOptions = {}) {
    return () => ({
        components: { DataTable, Button, EmptyState, Formatted },
        setup: () => ({
            columns: options.columns ?? columns,
            rows: options.rows ?? rows,
            sort: ref(options.sort ?? null),
            loading: options.loading ?? false,
            selectedKeys: options.selectedKeys ?? [],
            empty: options.empty ?? 'empty',
        }),
        template: `
            <div class="max-w-(--layout-screen-md) rounded-md border border-border bg-surface">
                <DataTable :columns="columns" :rows="rows" label="Країни" :sort="sort" :loading="loading" :selected-keys="selectedKeys" @sort="sort = $event">
                    <template #cell="{ column, value }">
                        <Formatted v-if="column.key === 'area'" kind="number" :value="value" />
                        <Formatted v-else-if="column.key === 'deletedAt'" kind="datetime" :value="value" />
                        <template v-else>{{ value ?? '—' }}</template>
                    </template>
                    <template #actions>
                        <Button variant="quiet" size="compact" icon="rotate-ccw" label="Відновити" data-action="restore" />
                        <Button variant="quiet" size="compact" icon="trash-2" label="Видалити остаточно" data-action="forceDelete" />
                    </template>
                    <template #empty>
                        <EmptyState v-if="empty === 'empty'" icon="trash-2" title="Кошик порожній" />
                        <EmptyState v-else icon="search" title="Нічого не знайдено">
                            <template #action><Button>Скинути фільтри</Button></template>
                        </EmptyState>
                    </template>
                </DataTable>
            </div>
        `,
    });
}

const meta: Meta<typeof DataTable> = {
    title: 'Components/DataTable',
    component: DataTable,
};

export default meta;

type Story = StoryObj<typeof DataTable>;

export const Default: Story = { render: story() };

export const SortedAscending: Story = { render: story({ sort: { key: 'name', direction: 'asc' } }) };

export const SortedDescending: Story = { render: story({ sort: { key: 'area', direction: 'desc' } }) };

export const RowHover: Story = { render: story(), parameters: { pseudo: { hover: ['tbody tr:first-child'] } } };

export const RowSelected: Story = { render: story({ selectedKeys: [2] }) };

export const Loading: Story = { render: story({ loading: true }) };

export const Empty: Story = { render: story({ rows: [] }) };

export const NothingFound: Story = { render: story({ rows: [], empty: 'nothingFound' }) };

export const WideScroll: Story = {
    render: story({
        columns: Array.from({ length: 12 }, (_, index) => ({ key: index === 0 ? 'name' : 'code', label: `Стовпець ${index + 1}` })).map(
            (column, index) => ({ ...column, key: index === 0 ? 'name' : index === 1 ? 'code' : `extra${index}` }),
        ),
    }),
};
