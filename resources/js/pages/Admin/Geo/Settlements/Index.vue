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

type SettlementRow = {
    id: number;
    name: string;
    label: string;
    kind: string | null;
    district: string | null;
    region: string | null;
    country: string;
    showUrl: string;
    editUrl: string;
    destroyUrl: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<SettlementRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
    filterValues: { country: LookupValue | null; region: LookupValue | null; district: LookupValue | null };
    lookupUrls: { country: string; region: string; district: string };
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts', 'filterValues']);

const columns = computed<DataColumn[]>(() => [
    { key: 'name', label: t('ui.geo.settlements.columns.name'), sortable: true },
    { key: 'kind', label: t('ui.geo.settlements.columns.kind') },
    { key: 'district', label: t('ui.geo.settlements.columns.district') },
    { key: 'region', label: t('ui.geo.settlements.columns.region') },
    { key: 'country', label: t('ui.geo.settlements.columns.country') },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

/**
 * Filters as chosen; they reach the address on «Apply». After a reload the server labels them.
 */
const country = ref<LookupValue | null>(null);
const region = ref<LookupValue | null>(null);
const district = ref<LookupValue | null>(null);

watch(
    () => [listQuery.value.filter, props.filterValues] as const,
    ([filter, values]) => {
        country.value = restoreLookupFilter(filter.country, values.country);
        region.value = restoreLookupFilter(filter.region, values.region);
        district.value = restoreLookupFilter(filter.district, values.district);
    },
    { immediate: true },
);

function rowActions(row: SettlementRow): ListRowAction[] {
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
            moveToTrash: { url: row.destroyUrl, title: row.label },
        });
    }

    return actions;
}

function applyFilters(): void {
    visit({
        filter: {
            country: lookupFilterParam(country.value),
            region: lookupFilterParam(region.value),
            district: lookupFilterParam(district.value),
        },
    });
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
        :empty-description="t('ui.geo.settlements.empty')"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @apply-filters="applyFilters"
        @reset-filters="visit({ filter: {} })"
        @reset-all="visit({ search: '', filter: {} })"
    >
        <template #filters>
            <FormField id="filter-country" :label="t('ui.geo.settlements.filters.country')">
                <LookupField v-model="country" :endpoint="lookupUrls.country" :min-length="0" />
            </FormField>
            <FormField id="filter-region" :label="t('ui.geo.settlements.filters.region')">
                <LookupField v-model="region" :endpoint="lookupUrls.region" :constraints="{ country: country?.id }" />
            </FormField>
            <FormField id="filter-district" :label="t('ui.geo.settlements.filters.district')">
                <LookupField v-model="district" :endpoint="lookupUrls.district" :constraints="{ region: region?.id }" />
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
