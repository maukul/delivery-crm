<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import FormField from '../../../../components/form/FormField.vue';
import { lookupFilterParam, restoreLookupFilter, type LookupValue } from '../../../../components/form/lookup';
import LookupField from '../../../../components/form/LookupField.vue';
import ListTemplate, { type ListPage, type ListRowAction } from '../../../../components/templates/ListTemplate.vue';
import type { DataColumn, TableSort } from '../../../../components/ui/DataTable.vue';
import { useListQuery } from '../../../../composables/useListQuery';
import { orDash } from '../../../../lib/format';
import { useTrans } from '../../../../lib/i18n';
import { activeFilterCount } from '../../../../lib/url-state';
import type { Locale } from '../../../../types';

type StreetRow = {
    id: number;
    name: string;
    type: string | null;
    settlement: string;
    postal_code: string | null;
    showUrl: string;
    editUrl: string;
    destroyUrl: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<StreetRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
    filterValues: { settlement: LookupValue | null; type: LookupValue | null };
    lookupUrls: { settlement: string; type: string };
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts', 'filterValues']);

const columns = computed<DataColumn[]>(() => [
    { key: 'name', label: t('ui.geo.streets.columns.name'), sortable: true },
    { key: 'type', label: t('ui.geo.streets.columns.type') },
    { key: 'settlement', label: t('ui.geo.streets.columns.settlement') },
    { key: 'postal_code', label: t('ui.geo.streets.columns.postal_code'), mono: true },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

/**
 * Filters as chosen; they reach the address on «Apply». After a reload the server labels them.
 */
const settlement = ref<LookupValue | null>(null);
const type = ref<LookupValue | null>(null);

watch(
    () => [listQuery.value.filter, props.filterValues] as const,
    ([filter, values]) => {
        settlement.value = restoreLookupFilter(filter.settlement, values.settlement);
        type.value = restoreLookupFilter(filter.type, values.type);
    },
    { immediate: true },
);

function rowActions(row: StreetRow): ListRowAction[] {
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
            moveToTrash: { url: row.destroyUrl, title: row.type === null ? row.name : `${row.type} ${row.name}` },
        });
    }

    return actions;
}

function applyFilters(): void {
    visit({ filter: { settlement: lookupFilterParam(settlement.value), type: lookupFilterParam(type.value) } });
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
        :empty-description="t('ui.geo.streets.empty')"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @apply-filters="applyFilters"
        @reset-filters="visit({ filter: {} })"
        @reset-all="visit({ search: '', filter: {} })"
    >
        <template #filters>
            <FormField id="filter-settlement" :label="t('ui.geo.streets.filters.settlement')">
                <LookupField v-model="settlement" :endpoint="lookupUrls.settlement" />
            </FormField>
            <FormField id="filter-type" :label="t('ui.geo.streets.filters.type')">
                <LookupField v-model="type" :endpoint="lookupUrls.type" :min-length="0" />
            </FormField>
        </template>
        <template #cell="{ column, row, value }">
            <Link v-if="column.key === 'name'" :href="row.showUrl" class="focus-ring rounded-xs break-words text-link underline underline-offset-2 hover:text-link-hover">
                {{ value }}
            </Link>
            <template v-else>{{ orDash(value as string | null) }}</template>
        </template>
    </ListTemplate>
</template>
