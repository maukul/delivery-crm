<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import { useTrans } from '../../lib/i18n';
import type { SharedProps } from '../../types';

const props = defineProps<{
    title: string;
}>();

const { t } = useTrans();
const page = usePage<SharedProps>();
const tabTitle = computed(() => `${props.title} — ${page.props.app.name}`);
</script>

<template>
    <Head :title="tabTitle" />
    <div class="grid gap-3">
        <h1 class="text-page-title text-text">{{ title }}</h1>
        <EmptyState icon="house" :title="t('ui.home.empty.title')" :description="t('ui.home.empty.description')" />
    </div>
</template>
