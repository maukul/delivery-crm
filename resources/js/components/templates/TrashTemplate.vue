<script setup lang="ts">
import { computed } from 'vue';
import { formatNumber } from '../../lib/format';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import Button from '../ui/Button.vue';
import DataTable, { type DataColumn } from '../ui/DataTable.vue';
import EmptyState from '../ui/EmptyState.vue';
import Formatted from '../ui/Formatted.vue';
import type { PageAction } from '../ui/PageHeader.vue';
import Pagination from '../ui/Pagination.vue';
import SearchField from '../ui/SearchField.vue';
import AdminPage from './AdminPage.vue';

export type TrashRow = {
    id: number;
    title: string;
    deleted_at: string | null;
    restoreUrl: string;
    forceDeleteUrl: string;
};

export type TrashPage = {
    data: TrashRow[];
    current_page: number;
    per_page: number;
    total: number;
};

const props = withDefaults(
    defineProps<{
        title: string;
        /**
         * The list of the section; none when the section has no list page.
         */
        listUrl?: string | null;
        items: TrashPage;
        /**
         * The search the shown records match; empty when there is none.
         */
        search: string;
        /**
         * Matches of the search in the other interface languages.
         */
        otherLocaleCounts?: Partial<Record<Locale, number>>;
        /**
         * A newer list is on its way.
         */
        loading?: boolean;
    }>(),
    { listUrl: null, otherLocaleCounts: () => ({}), loading: false },
);

/**
 * The query typed in the search field.
 */
const query = defineModel<string>('query', { default: '' });

const emit = defineEmits<{
    /**
     * Show the records that match this query, from the first page.
     */
    search: [query: string];
    /**
     * Show another page with the same search.
     */
    page: [page: number];
}>();

const { t, choice, locale } = useTrans();

const columns = computed<DataColumn[]>(() => [
    { key: 'title', label: t('ui.trash.columns.title') },
    { key: 'deleted_at', label: t('ui.trash.columns.deletedAt') },
]);

const actions = computed<PageAction[]>(() =>
    props.listUrl ? [{ key: 'list', label: t('ui.trash.toList'), icon: 'chevron-left', href: props.listUrl }] : [],
);

/**
 * «Found in other languages: Ukrainian — 3, Russian — 1»; languages without matches are left out.
 */
const otherLocalesHint = computed<string | null>(() => {
    const matches = (Object.entries(props.otherLocaleCounts) as [Locale, number][]).filter(([, count]) => count > 0);

    if (matches.length === 0) {
        return null;
    }

    const list = matches
        .map(([language, count]) =>
            t('ui.search.match', { language: t(`ui.search.inLocale.${language}`), count: formatNumber(count, locale.value) }),
        )
        .join(', ');

    return choice('ui.search.otherLocales', matches.length, { matches: list });
});

function resetSearch(): void {
    query.value = '';
    emit('search', '');
}
</script>

<template>
    <AdminPage :title="title" :breadcrumbs="[{ label: t('ui.trash.crumb') }]" :actions="actions">
        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-2">
                <SearchField v-model="query" @search="(value) => emit('search', value)" />
                <p v-if="otherLocalesHint" class="text-body text-text-muted" data-other-locales>{{ otherLocalesHint }}</p>
            </div>
            <DataTable :columns="columns" :rows="items.data" :label="title" :loading="loading">
                <template #cell="{ column, row, value }">
                    <Formatted v-if="column.key === 'deleted_at'" kind="datetime" :value="row.deleted_at" />
                    <template v-else>{{ value }}</template>
                </template>
                <template #empty>
                    <EmptyState
                        v-if="search === ''"
                        icon="trash-2"
                        :title="t('ui.trash.empty.title')"
                        :description="t('ui.trash.empty.description')"
                    />
                    <EmptyState
                        v-else
                        icon="search"
                        :title="t('ui.search.nothingFound.title')"
                        :description="t('ui.search.nothingFound.description')"
                    >
                        <template #action>
                            <Button @click="resetSearch">{{ t('ui.search.reset') }}</Button>
                        </template>
                    </EmptyState>
                </template>
            </DataTable>
            <Pagination :page="items.current_page" :per-page="items.per_page" :total="items.total" @change="(page) => emit('page', page)" />
        </div>
    </AdminPage>
</template>
