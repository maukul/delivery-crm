<script setup lang="ts">
import type { RadioOption } from '../../../../components/form/RadioGroup.vue';
import ServiceForm, { type ServiceValues } from '../../../../components/dictionaries/ServiceForm.vue';

defineProps<{
    title: string;
    action: string;
    listUrl: string;
    service: ServiceValues;
    codeLocked: boolean;
    scopes: RadioOption[];
    currencies: { value: number; label: string }[];
}>();
</script>

<template>
    <ServiceForm
        :title="title"
        method="post"
        :action="action"
        :list-url="listUrl"
        :values="service"
        :options="{ scopes, currencies }"
        :code-locked="codeLocked"
    />
</template>
