<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ListTemplate, { type ListPage, type ListRowAction } from '../../../../components/templates/ListTemplate.vue';
import type { DataColumn, TableSort } from '../../../../components/ui/DataTable.vue';
import { useListQuery } from '../../../../composables/useListQuery';
import { useTrans } from '../../../../lib/i18n';
import type { Locale } from '../../../../types';

type StreetTypeRow = {
    id: number;
    name: string;
    short_name: string;
    showUrl: string;
    editUrl: string;
    destroyUrl: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<StreetTypeRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts']);

const columns = computed<DataColumn[]>(() => [
    { key: 'name', label: t('ui.geo.street_types.columns.name'), sortable: true },
    { key: 'short_name', label: t('ui.geo.street_types.columns.short_name') },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

function rowActions(row: StreetTypeRow): ListRowAction[] {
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
            moveToTrash: { url: row.destroyUrl, title: `${row.name} (${row.short_name})` },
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
        :empty-description="t('ui.geo.street_types.empty')"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @reset-all="visit({ search: '', filter: {} })"
    >
        <template #cell="{ column, row, value }">
            <Link v-if="column.key === 'name'" :href="row.showUrl" class="focus-ring rounded-xs break-words text-link underline underline-offset-2 hover:text-link-hover">
                {{ value }}
            </Link>
            <template v-else>{{ value }}</template>
        </template>
    </ListTemplate>
</template>
