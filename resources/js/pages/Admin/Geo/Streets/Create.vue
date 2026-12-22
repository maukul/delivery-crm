<script setup lang="ts">
import StreetForm, { type StreetChoices, type StreetValues } from '../../../../components/geo/StreetForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    street: StreetValues;
    choices: StreetChoices;
    lookupUrls: { settlement: string; type: string };
}>();
</script>

<template>
    <StreetForm
        :title="title"
        method="post"
        :action="action"
        :list-url="listUrl"
        :values="street"
        :choices="choices"
        :lookup-urls="lookupUrls"
    />
</template>
