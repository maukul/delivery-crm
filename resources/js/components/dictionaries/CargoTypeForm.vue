<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type CargoTypeValues = {
    name: Partial<Record<Locale, string | null>>;
};

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: CargoTypeValues;
}>();

const { t } = useTrans();

const form = useForm<CargoTypeValues>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.dictionaries.groups.main')">
            <TranslationField v-model="form.name" name="name" :label="t('ui.dictionaries.cargo_types.fields.name')" :errors="form.errors" />
        </Panel>
    </FormTemplate>
</template>
