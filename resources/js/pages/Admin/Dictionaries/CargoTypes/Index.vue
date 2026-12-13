<script setup lang="ts">
import { computed } from 'vue';
import ListTemplate, { type ListPage, type ListRowAction } from '../../../../components/templates/ListTemplate.vue';
import type { DataColumn, TableSort } from '../../../../components/ui/DataTable.vue';
import { useListQuery } from '../../../../composables/useListQuery';
import { useTrans } from '../../../../lib/i18n';
import type { Locale } from '../../../../types';

type CargoTypeRow = {
    id: number;
    name: string;
    editUrl: string;
    destroyUrl: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<CargoTypeRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts']);

const columns = computed<DataColumn[]>(() => [
    { key: 'name', label: t('ui.dictionaries.cargo_types.columns.name'), sortable: true },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

function rowActions(row: CargoTypeRow): ListRowAction[] {
    const actions: ListRowAction[] = [];

    if (props.abilities.update) {
        actions.push({ key: 'edit', label: t('ui.list.actions.edit'), icon: 'pencil', href: row.editUrl });
    }

    if (props.abilities.delete) {
        actions.push({
            key: 'delete',
            label: t('ui.list.actions.delete'),
            icon: 'trash-2',
            danger: true,
            moveToTrash: { url: row.destroyUrl, title: row.name },
        });
    }

    return actions;
}
</script>

<template>
    <ListTemplate
        v-model:query="searchText"
        :title="title"
        :create-url="abilities.create ? createUrl : null"
        :trash-url="abilities.trash ? trashUrl : null"
        :columns="columns"
        :items="items"
        :row-actions="rowActions"
        :search="search"
        :other-locale-counts="otherLocaleCounts"
        :sort="sort"
        :loading="loading"
        :empty-description="t('ui.dictionaries.cargo_types.empty')"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @reset-all="visit({ search: '' })"
    />
</template>
