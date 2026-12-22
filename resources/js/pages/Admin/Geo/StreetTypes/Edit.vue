<script setup lang="ts">
import StreetTypeForm, { type StreetTypeValues } from '../../../../components/geo/StreetTypeForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    showUrl: string;
    streetType: StreetTypeValues;
}>();
</script>

<template>
    <StreetTypeForm :title="title" method="put" :action="action" :list-url="listUrl" :values="streetType" />
</template>
