<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import FormField from '../../../../../resources/js/components/form/FormField.vue';
import SelectField from '../../../../../resources/js/components/form/SelectField.vue';
import TextInput from '../../../../../resources/js/components/form/TextInput.vue';
import ListTemplate, { type ListPage, type ListRowAction } from '../../../../../resources/js/components/templates/ListTemplate.vue';
import type { DataColumn, TableSort } from '../../../../../resources/js/components/ui/DataTable.vue';
import Formatted from '../../../../../resources/js/components/ui/Formatted.vue';
import { useListQuery } from '../../../../../resources/js/composables/useListQuery';
import { useTrans } from '../../../../../resources/js/lib/i18n';
import { activeFilterCount } from '../../../../../resources/js/lib/url-state';
import type { Locale } from '../../../../../resources/js/types';

type CountryRow = {
    id: number;
    name: string;
    code: string;
    area: number | null;
    editUrl: string;
    destroyUrl: string;
};

type Texts = {
    columns: { name: string; code: string; area: string };
    filters: { code: string; has_area: string; has_area_yes: string; has_area_no: string };
    empty: string;
};

const props = defineProps<{
    title: string;
    abilities: { create: boolean; update: boolean; delete: boolean; trash: boolean };
    createUrl: string;
    trashUrl: string;
    items: ListPage<CountryRow>;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
    texts: Texts;
}>();

const { t } = useTrans();

const { listQuery, searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts']);

const columns = computed<DataColumn[]>(() => [
    { key: 'name', label: props.texts.columns.name, sortable: true },
    { key: 'code', label: props.texts.columns.code, mono: true },
    { key: 'area', label: props.texts.columns.area, sortable: true, align: 'end' },
]);

const sort = computed<TableSort | null>(() =>
    listQuery.value.sort && listQuery.value.direction ? { key: listQuery.value.sort, direction: listQuery.value.direction } : null,
);

/**
 * Filter fields as typed; they reach the address on «Apply».
 */
const code = ref<string | null>('');
const hasArea = ref<string | null>(null);

watch(
    () => listQuery.value.filter,
    (filter) => {
        code.value = filter.code ?? '';
        hasArea.value = filter.has_area ?? null;
    },
    { immediate: true },
);

const hasAreaOptions = computed(() => [
    { value: '1', label: props.texts.filters.has_area_yes },
    { value: '0', label: props.texts.filters.has_area_no },
]);

function rowActions(row: CountryRow): ListRowAction[] {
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
    visit({ filter: { code: (code.value ?? '').trim(), has_area: hasArea.value ?? '' } });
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
        :empty-description="texts.empty"
        @search="(value) => visit({ search: value }, true)"
        @page="(number) => visit({ page: number })"
        @sort="(next) => visit({ sort: next?.key ?? null, direction: next?.direction ?? null })"
        @apply-filters="applyFilters"
        @reset-filters="visit({ filter: {} })"
        @reset-all="visit({ search: '', filter: {} })"
    >
        <template #filters>
            <FormField id="filter-code" :label="texts.filters.code">
                <TextInput v-model="code" />
            </FormField>
            <FormField id="filter-has-area" :label="texts.filters.has_area">
                <SelectField v-model="hasArea" :options="hasAreaOptions" />
            </FormField>
        </template>
        <template #cell="{ column, row, value }">
            <Formatted v-if="column.key === 'area'" kind="number" :value="row.area" :max-fraction-digits="3" />
            <template v-else>{{ value }}</template>
        </template>
    </ListTemplate>
</template>
