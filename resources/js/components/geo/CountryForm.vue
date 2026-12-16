<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import TextInput from '../form/TextInput.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type CountryValues = {
    name: Partial<Record<Locale, string | null>>;
    code: string | null;
};

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: CountryValues;
}>();

const { t } = useTrans();

const form = useForm<CountryValues>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.geo.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.geo.countries.fields.name')" :errors="form.errors" />
                <FormField id="field-code" :label="t('ui.geo.countries.fields.code')" required :hint="t('ui.geo.countries.hints.code')" :error="form.errors.code">
                    <TextInput v-model="form.code" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
