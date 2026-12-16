<script setup lang="ts">
import type { LookupValue } from '../../../../components/form/lookup';
import DistrictForm, { type DistrictValues } from '../../../../components/geo/DistrictForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    showUrl: string;
    district: DistrictValues;
    choices: { region: LookupValue | null };
    lookupUrls: { region: string };
}>();
</script>

<template>
    <DistrictForm
        :title="title"
        method="put"
        :action="action"
        :list-url="listUrl"
        :values="district"
        :choices="choices"
        :lookup-urls="lookupUrls"
    />
</template>
