import type { Meta, StoryObj } from '@storybook/vue3-vite';
import FormField from '../form/FormField.vue';
import TextInput from '../form/TextInput.vue';
import type { DataColumn } from '../ui/DataTable.vue';
import ListTemplate, { type ListPage, type ListRowAction } from './ListTemplate.vue';

type CityRow = {
    id: number;
    name: string;
    code: string;
    population: number | null;
};

const names = ['Київ', 'Львів', 'Одеса', 'Харків', 'Дніпро', 'Запоріжжя', 'Вінниця', 'Полтава'];

function rows(count: number): CityRow[] {
    return Array.from({ length: count }, (_, index) => ({
        id: index + 1,
        name: names[index % names.length],
        code: `C${String(index + 1).padStart(3, '0')}`,
        population: index % 4 === 3 ? null : 100_000 * (index + 1),
    }));
}

function listPage(data: CityRow[], total = data.length): ListPage<CityRow> {
    return { data, current_page: 1, per_page: 25, total };
}

const columns: DataColumn[] = [
    { key: 'name', label: 'Назва', sortable: true },
    { key: 'code', label: 'Код', mono: true },
    { key: 'population', label: 'Населення', sortable: true, align: 'end' },
];

const editAndDelete = (row: CityRow): ListRowAction[] => [
    { key: 'edit', label: 'Редагувати', icon: 'pencil', href: `/admin/cities/${row.id}/edit` },
    { key: 'delete', label: 'Видалити', icon: 'trash-2', danger: true, moveToTrash: { url: `/admin/cities/${row.id}`, title: row.name } },
];

/**
 * Three row actions do not fit as buttons and go into the action menu.
 */
const threeActions = (row: CityRow): ListRowAction[] => [
    { key: 'edit', label: 'Редагувати', icon: 'pencil', href: `/admin/cities/${row.id}/edit` },
    { key: 'print', label: 'Друкувати', icon: 'printer' },
    { key: 'delete', label: 'Видалити', icon: 'trash-2', danger: true, moveToTrash: { url: `/admin/cities/${row.id}`, title: row.name } },
];

const meta: Meta<typeof ListTemplate<CityRow>> = {
    title: 'Templates/ListTemplate',
    component: ListTemplate,
    args: {
        title: 'Міста',
        createUrl: '/admin/cities/create',
        trashUrl: '/admin/cities/trash',
        columns,
        rowActions: editAndDelete,
        search: '',
        query: '',
    },
};

export default meta;

type Story = StoryObj<typeof ListTemplate<CityRow>>;

/**
 * A page of records out of 60 with «Create», the trash and two actions in each row.
 */
export const Default: Story = {
    args: { items: listPage(rows(25), 60) },
};

/**
 * Sorted by name, descending.
 */
export const Sorted: Story = {
    args: { items: listPage(rows(8)), sort: { key: 'name', direction: 'desc' } },
};

/**
 * Filter fields with two filters in effect.
 */
export const WithFilters: Story = {
    args: { items: listPage(rows(3)), activeFilterCount: 2 },
    render: (args) => ({
        components: { ListTemplate, FormField, TextInput },
        setup: () => ({ args }),
        template: `
            <ListTemplate v-bind="args">
                <template #filters>
                    <FormField label="Код"><TextInput model-value="C00" /></FormField>
                    <FormField label="Область"><TextInput model-value="Київська" /></FormField>
                </template>
            </ListTemplate>
        `,
    }),
};

export const Loading: Story = {
    args: { items: listPage(rows(3)), search: 'київ', query: 'київ', loading: true },
};

/**
 * No records yet: an explanation and «Create».
 */
export const Empty: Story = {
    args: { items: listPage([]) },
};

/**
 * The search and filters match nothing; «Reset filters» returns the whole list.
 */
export const NothingFound: Story = {
    args: { items: listPage([]), search: 'кир', query: 'кир', activeFilterCount: 1, otherLocaleCounts: { en: 2 } },
};

/**
 * Without the rights to create, delete and view the trash: only «Edit» in rows.
 */
export const EditOnly: Story = {
    args: {
        items: listPage(rows(3)),
        createUrl: null,
        trashUrl: null,
        rowActions: (row: CityRow) => [{ key: 'edit', label: 'Редагувати', icon: 'pencil', href: `/admin/cities/${row.id}/edit` }],
    },
};

/**
 * More than two row actions, in the action menu.
 */
export const ActionMenu: Story = {
    args: { items: listPage(rows(3)), rowActions: threeActions },
};

/**
 * «Delete» asks first, names the record and says it can be restored.
 */
export const MoveToTrashDialog: Story = {
    args: { items: listPage(rows(3)) },
    play: ({ canvasElement }) => {
        canvasElement.querySelector<HTMLElement>('[data-action="delete"]')?.click();
    },
};
