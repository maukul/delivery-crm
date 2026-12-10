<script setup lang="ts">
import AdminPage from '../../../../../resources/js/components/templates/AdminPage.vue';

defineProps<{
    title: string;
    items: { data: { id: number; name: string }[] };
}>();
</script>

<template>
    <AdminPage :title="title">
        <ul>
            <li v-for="country in items.data" :key="country.id">{{ country.name }}</li>
        </ul>
    </AdminPage>
</template>
