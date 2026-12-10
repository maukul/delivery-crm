<script setup lang="ts">
import TrashTemplate, { type TrashAbilities, type TrashPage } from '../../../components/templates/TrashTemplate.vue';
import { useListQuery } from '../../../composables/useListQuery';
import type { Locale } from '../../../types';

defineProps<{
    title: string;
    listUrl: string | null;
    items: TrashPage;
    abilities: TrashAbilities;
    search: string;
    otherLocaleCounts: Partial<Record<Locale, number>>;
}>();

const { searchText, loading, visit } = useListQuery(['items', 'search', 'otherLocaleCounts']);
</script>

<template>
    <TrashTemplate
        v-model:query="searchText"
        :title="title"
        :list-url="listUrl"
        :items="items"
        :abilities="abilities"
        :search="search"
        :other-locale-counts="otherLocaleCounts"
        :loading="loading"
        @search="(search) => visit({ search }, true)"
        @page="(number) => visit({ page: number })"
    />
</template>
