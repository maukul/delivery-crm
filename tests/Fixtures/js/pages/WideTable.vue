<script setup lang="ts">
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';
import DataTable, { type DataColumn } from '../../../../resources/js/components/ui/DataTable.vue';

defineProps<{
    title: string;
}>();

const columns: DataColumn[] = Array.from({ length: 20 }, (_, index) => ({ key: `c${index + 1}`, label: `Column ${index + 1}` }));

const rows = Array.from({ length: 5 }, (_, row) =>
    Object.fromEntries([['id', row + 1], ...columns.map((column) => [column.key, `Value ${row + 1}.${column.key}`])]),
);
</script>

<template>
    <AdminPage :title="title">
        <DataTable :columns="columns" :rows="rows" label="Wide table" />
    </AdminPage>
</template>
