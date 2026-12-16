<script setup lang="ts">
import type { LookupValue } from '../../../../components/form/lookup';
import RegionForm, { type RegionValues } from '../../../../components/geo/RegionForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    region: RegionValues;
    choices: { country: LookupValue | null };
    lookupUrls: { country: string };
}>();
</script>

<template>
    <RegionForm
        :title="title"
        method="post"
        :action="action"
        :list-url="listUrl"
        :values="region"
        :choices="choices"
        :lookup-urls="lookupUrls"
    />
</template>
