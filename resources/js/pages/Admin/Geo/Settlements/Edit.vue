<script setup lang="ts">
import SettlementForm, { type SettlementChoices, type SettlementValues } from '../../../../components/geo/SettlementForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    showUrl: string;
    settlement: SettlementValues;
    choices: SettlementChoices;
    lookupUrls: { country: string; region: string; district: string };
}>();
</script>

<template>
    <SettlementForm
        :title="title"
        method="put"
        :action="action"
        :list-url="listUrl"
        :values="settlement"
        :choices="choices"
        :lookup-urls="lookupUrls"
    />
</template>
