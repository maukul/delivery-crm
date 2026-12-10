<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import ErrorTemplate from '../../components/templates/ErrorTemplate.vue';
import { useTrans } from '../../lib/i18n';

const props = defineProps<{
    status: number;
    group: 'client' | 'server';
    homeUrl: string;
    app: { name: string; version: string };
}>();

const { t } = useTrans();

/**
 * Codes with their own explanation; any other code is explained by its group.
 */
const explained = [403, 404, 419, 500, 503];

const key = computed(() => (explained.includes(props.status) ? String(props.status) : props.group));
const title = computed(() => t(`ui.errors.${key.value}.title`));
</script>

<template>
    <Head :title="`${title} — ${app.name}`" />
    <ErrorTemplate
        :status="status"
        :title="title"
        :description="t(`ui.errors.${key}.description`)"
        :action="t(`ui.errors.${key}.action`)"
        :home-url="homeUrl"
        :can-reload="status === 419"
    />
</template>
