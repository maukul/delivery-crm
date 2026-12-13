<script setup lang="ts">
import CurrencyForm, { type CurrencyValues } from '../../../../components/dictionaries/CurrencyForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    currency: CurrencyValues;
    codeLocked: boolean;
    isBase: boolean;
}>();
</script>

<template>
    <CurrencyForm :title="title" method="post" :action="action" :list-url="listUrl" :values="currency" :code-locked="codeLocked" :is-base="isBase" />
</template>
