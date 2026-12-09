<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <AdminPage :title="title">
        <p><Link href="/admin" data-test="home-link">Home</Link></p>
    </AdminPage>
</template>
