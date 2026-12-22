<script setup lang="ts">
import StreetTypeForm, { type StreetTypeValues } from '../../../../components/geo/StreetTypeForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    streetType: StreetTypeValues;
}>();
</script>

<template>
    <StreetTypeForm :title="title" method="post" :action="action" :list-url="listUrl" :values="streetType" />
</template>
