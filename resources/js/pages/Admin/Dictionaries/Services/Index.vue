<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import FormField from '../../../../components/form/FormField.vue';
import SelectField, { type SelectOption } from '../../../../components/form/SelectField.vue';
import ListTemplate, { type ListPage, type ListRowAction } from '../../../../components/templates/ListTemplate.vue';
import type { DataColumn, TableSort } from '../../../../components/ui/DataTable.vue';
import Formatted from '../../../../components/ui/Formatted.vue';
import { useListQuery } from '../../../../composables/useListQuery';
import { useTrans } from '../../../../lib/i18n';
import { activeFilterCount } from '../../../../lib/url-state';
import type { Locale } from '../../../../types';

type ServiceRow = {
    id: number;
    name: string;
    code: string;
    scope: string;
    currencyCode: string;
    volumetricFactor: number;
    showInWidget: boolean;
    position: number;
    editUrl: string;
    destroyUrl: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<ServiceRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
    filters: {
        scopes: SelectOption[];
        currencies: { value: number; label: string }[];
    };
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts']);

const columns = computed<DataColumn[]>(() => [
    { key: 'name', label: t('ui.dictionaries.services.columns.name'), sortable: true },
    { key: 'code', label: t('ui.dictionaries.services.columns.code'), sortable: true, mono: true },
    { key: 'scope', label: t('ui.dictionaries.services.columns.scope') },
    { key: 'currencyCode', label: t('ui.dictionaries.services.columns.currency'), mono: true },
    { key: 'volumetricFactor', label: t('ui.dictionaries.services.columns.volumetricFactor'), align: 'end' },
    { key: 'showInWidget', label: t('ui.dictionaries.services.columns.showInWidget') },
    { key: 'position', label: t('ui.dictionaries.services.columns.position'), sortable: true, align: 'end' },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

/**
 * Filters as chosen; they reach the address on «Apply».
 */
const scope = ref<string | null>(null);
const currency = ref<string | null>(null);
const widget = ref<string | null>(null);

watch(
    () => listQuery.value.filter,
    (filter) => {
        scope.value = filter.scope ?? null;
        currency.value = filter.currency ?? null;
        widget.value = filter.widget ?? null;
    },
    { immediate: true },
);

const currencyOptions = computed<SelectOption[]>(() =>
    props.filters.currencies.map((option) => ({ value: String(option.value), label: option.label })),
);

const yesNoOptions = computed<SelectOption[]>(() => [
    { value: '1', label: t('ui.common.yes') },
    { value: '0', label: t('ui.common.no') },
]);

function rowActions(row: ServiceRow): ListRowAction[] {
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

function applyFilters(): void {
    visit({ filter: { scope: scope.value ?? '', currency: currency.value ?? '', widget: widget.value ?? '' } });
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
        :empty-description="t('ui.dictionaries.services.empty')"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @apply-filters="applyFilters"
        @reset-filters="visit({ filter: {} })"
        @reset-all="visit({ search: '', filter: {} })"
    >
        <template #filters>
            <FormField id="filter-scope" :label="t('ui.dictionaries.services.filters.scope')">
                <SelectField v-model="scope" :options="filters.scopes" />
            </FormField>
            <FormField id="filter-currency" :label="t('ui.dictionaries.services.filters.currency')">
                <SelectField v-model="currency" :options="currencyOptions" />
            </FormField>
            <FormField id="filter-widget" :label="t('ui.dictionaries.services.filters.widget')">
                <SelectField v-model="widget" :options="yesNoOptions" />
            </FormField>
        </template>
        <template #cell="{ column, row, value }">
            <Formatted v-if="column.key === 'volumetricFactor'" kind="measure" :value="row.volumetricFactor" unit="kg/m3" :max-fraction-digits="2" />
            <template v-else-if="column.key === 'showInWidget'">{{ row.showInWidget ? t('ui.common.yes') : t('ui.common.no') }}</template>
            <template v-else>{{ value }}</template>
        </template>
    </ListTemplate>
</template>
