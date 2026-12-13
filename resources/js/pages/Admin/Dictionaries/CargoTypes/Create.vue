<script setup lang="ts">
import CargoTypeForm, { type CargoTypeValues } from '../../../../components/dictionaries/CargoTypeForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    cargoType: CargoTypeValues;
}>();
</script>

<template>
    <CargoTypeForm :title="title" method="post" :action="action" :list-url="listUrl" :values="cargoType" />
</template>
