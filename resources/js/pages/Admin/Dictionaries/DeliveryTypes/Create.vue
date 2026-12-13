<script setup lang="ts">
import DeliveryTypeForm, { type DeliveryTypeValues } from '../../../../components/dictionaries/DeliveryTypeForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    deliveryType: DeliveryTypeValues;
    codeLocked: boolean;
}>();
</script>

<template>
    <DeliveryTypeForm :title="title" method="post" :action="action" :list-url="listUrl" :values="deliveryType" :code-locked="codeLocked" />
</template>
