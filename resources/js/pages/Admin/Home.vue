<script setup lang="ts">
import AdminPage from '../../components/templates/AdminPage.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import { useTrans } from '../../lib/i18n';

defineProps<{
    title: string;
}>();

const { t } = useTrans();
</script>

<template>
    <AdminPage :title="title">
        <EmptyState icon="house" :title="t('ui.home.empty.title')" :description="t('ui.home.empty.description')" />
    </AdminPage>
</template>
