<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import FormField from '../../../../components/form/FormField.vue';
import SelectField from '../../../../components/form/SelectField.vue';
import ListTemplate, { type ListPage, type ListRowAction } from '../../../../components/templates/ListTemplate.vue';
import type { DataColumn, TableSort } from '../../../../components/ui/DataTable.vue';
import Formatted from '../../../../components/ui/Formatted.vue';
import StatusBadge from '../../../../components/ui/StatusBadge.vue';
import { useListQuery } from '../../../../composables/useListQuery';
import { useTrans } from '../../../../lib/i18n';
import { activeFilterCount } from '../../../../lib/url-state';
import type { Locale } from '../../../../types';

type CurrencyRow = {
    id: number;
    code: string;
    name: string;
    rate: string;
    rateChangedAt: string;
    isActive: boolean;
    isBase: boolean;
    editUrl: string;
    destroyUrl: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<CurrencyRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts']);

const columns = computed<DataColumn[]>(() => [
    { key: 'code', label: t('ui.dictionaries.currencies.columns.code'), sortable: true, mono: true },
    { key: 'name', label: t('ui.dictionaries.currencies.columns.name'), sortable: true },
    { key: 'rate', label: t('ui.dictionaries.currencies.columns.rate'), align: 'end' },
    { key: 'rateChangedAt', label: t('ui.dictionaries.currencies.columns.rateChangedAt') },
    { key: 'isActive', label: t('ui.dictionaries.currencies.columns.isActive') },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

/**
 * The filter as chosen; it reaches the address on «Apply».
 */
const active = ref<string | null>(null);

watch(
    () => listQuery.value.filter,
    (filter) => {
        active.value = filter.active ?? null;
    },
    { immediate: true },
);

const activeOptions = computed(() => [
    { value: '1', label: t('ui.common.yes') },
    { value: '0', label: t('ui.common.no') },
]);

function rowActions(row: CurrencyRow): ListRowAction[] {
    const actions: ListRowAction[] = [];

    if (props.abilities.update) {
        actions.push({ key: 'edit', label: t('ui.list.actions.edit'), icon: 'pencil', href: row.editUrl });
    }

    if (props.abilities.delete && !row.isBase) {
        actions.push({
            key: 'delete',
            label: t('ui.list.actions.delete'),
            icon: 'trash-2',
            danger: true,
            moveToTrash: { url: row.destroyUrl, title: `${row.code} — ${row.name}` },
        });
    }

    return actions;
}

function applyFilters(): void {
    visit({ filter: { active: active.value ?? '' } });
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
        :active-filter-count="activeFilterCount(listQuery)"
        :loading="loading"
        :empty-description="t('ui.dictionaries.currencies.empty')"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @apply-filters="applyFilters"
        @reset-filters="visit({ filter: {} })"
        @reset-all="visit({ search: '', filter: {} })"
    >
        <template #filters>
            <FormField id="filter-active" :label="t('ui.dictionaries.currencies.filters.active')">
                <SelectField v-model="active" :options="activeOptions" />
            </FormField>
        </template>
        <template #cell="{ column, row, value }">
            <Formatted v-if="column.key === 'rate'" kind="number" :value="row.rate" :max-fraction-digits="6" />
            <Formatted v-else-if="column.key === 'rateChangedAt'" kind="datetime" :value="row.rateChangedAt" />
            <StatusBadge v-else-if="column.key === 'isActive'" :tone="row.isActive ? 'green' : 'gray'">
                {{ row.isActive ? t('ui.dictionaries.currencies.statuses.active') : t('ui.dictionaries.currencies.statuses.inactive') }}
            </StatusBadge>
            <template v-else>{{ value }}</template>
        </template>
    </ListTemplate>
</template>
