<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <AdminPage :title="title">
        <p><Link href="/admin" data-test="home-link">Home</Link></p>
        <p><Link href="/admin/test/403" data-test="forbidden-link">Forbidden</Link></p>
        <p><Link href="/admin/test/500" data-test="failure-link">Failure</Link></p>
        <p><Link href="/admin/test/missing" data-test="missing-link">Missing</Link></p>
        <button type="button" data-test="inertia-patch" @click="router.patch('/admin/test/probe')">Patch</button>
        <!-- A plain form without the CSRF token: sending it reloads the whole page. -->
        <form method="post" action="/admin/test/post-only" data-test="plain-form">
            <button type="submit">Send</button>
        </form>
    </AdminPage>
</template>
