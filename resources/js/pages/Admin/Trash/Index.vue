<script setup lang="ts">
import AdminPage from '../../../components/templates/AdminPage.vue';

defineProps<{
    title: string;
    items: { data: { id: number; title: string }[] };
}>();
</script>

<template>
    <AdminPage :title="title">
        <ul>
            <li v-for="item in items.data" :key="item.id">{{ item.title }}</li>
        </ul>
    </AdminPage>
</template>
