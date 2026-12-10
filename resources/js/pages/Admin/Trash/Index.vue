<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import TrashTemplate, { type TrashAbilities, type TrashPage } from '../../../components/templates/TrashTemplate.vue';
import { changeListQuery, readListQuery, toQueryParams, type ListQuery } from '../../../lib/url-state';
import type { Locale } from '../../../types';

defineProps<{
    title: string;
    listUrl: string | null;
    items: TrashPage;
    abilities: TrashAbilities;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
}>();

const page = usePage();

/**
 * The search and page live in the address, so reloading and «Back» show the same list.
 */
const listQuery = computed<ListQuery>(() => readListQuery(page.url));

const query = ref<string>(listQuery.value.search);
const loading = ref<boolean>(false);

/**
 * The search this page asked for last. Its answer leaves the field alone, so typing that went on
 * meanwhile is kept; any other search in the address, after «Back» or «Forward», fills the field.
 */
let requestedSearch = listQuery.value.search;

watch(
    () => listQuery.value.search,
    (search) => {
        if (search !== requestedSearch) {
            requestedSearch = search;
            query.value = search;
        }
    },
);

/**
 * The visit in progress; a newer one replaces it, so an older answer never shows.
 */
let latestVisit = 0;

function visit(changes: Partial<ListQuery>, replace: boolean): void {
    const next = changeListQuery(listQuery.value, changes);
    const visitNumber = ++latestVisit;

    requestedSearch = next.search;

    router.get(window.location.pathname, toQueryParams(next), {
        only: ['items', 'search', 'otherLocaleCounts'],
        preserveState: true,
        preserveScroll: true,
        replace,
        onStart: () => {
            loading.value = true;
        },
        onFinish: () => {
            if (visitNumber === latestVisit) {
                loading.value = false;
            }
        },
    });
}
</script>

<template>
    <TrashTemplate
        v-model:query="query"
        :title="title"
        :list-url="listUrl"
        :items="items"
        :abilities="abilities"
        :search="search"
        :other-locale-counts="otherLocaleCounts"
        :loading="loading"
        @search="(search) => visit({ search }, true)"
        @page="(number) => visit({ page: number }, false)"
    />
</template>
