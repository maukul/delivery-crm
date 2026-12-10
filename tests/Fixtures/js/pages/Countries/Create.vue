<script setup lang="ts">
import CountryForm, { type CountryTexts } from '../../components/CountryForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    texts: CountryTexts;
}>();
</script>

<template>
    <CountryForm
        :title="title"
        :breadcrumbs="[{ label: title }]"
        method="post"
        :action="action"
        :list-url="listUrl"
        :values="{ name: {}, code: '', area: null }"
        :texts="texts"
    />
</template>
