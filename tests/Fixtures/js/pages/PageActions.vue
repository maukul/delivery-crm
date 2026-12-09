<script setup lang="ts">
import { computed } from 'vue';
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';
import type { PageAction } from '../../../../resources/js/components/ui/PageHeader.vue';

const props = defineProps<{
    title: string;
    actionCount: number;
}>();

const actions = computed<PageAction[]>(() =>
    ['Export', 'Print', 'Archive'].slice(0, props.actionCount).map((label) => ({ key: label.toLowerCase(), label })),
);
</script>

<template>
    <AdminPage :title="title" :primary-action="{ key: 'create', label: 'Create' }" :actions="actions" />
</template>
