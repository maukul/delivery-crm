<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    title: string;
    name: string;
    version: string;
    versionLabel: string;
}>();
</script>

<template>
    <Head :title="title" />
    <main>
        <h1>{{ name }}</h1>
        <p>{{ title }}</p>
        <p>{{ versionLabel }}</p>
    </main>
</template>
