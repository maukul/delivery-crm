<script setup lang="ts">
import CountryForm, { type CountryTexts, type CountryValues } from '../../components/CountryForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    country: CountryValues;
    texts: CountryTexts;
}>();
</script>

<template>
    <CountryForm :title="title" :breadcrumbs="[{ label: title }]" method="put" :action="action" :list-url="listUrl" :values="country" :texts="texts" />
</template>
