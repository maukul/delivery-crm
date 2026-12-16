<script setup lang="ts">
import CountryForm, { type CountryValues } from '../../../../components/geo/CountryForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    country: CountryValues;
}>();
</script>

<template>
    <CountryForm :title="title" method="post" :action="action" :list-url="listUrl" :values="country" />
</template>
