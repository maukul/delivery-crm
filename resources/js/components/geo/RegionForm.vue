<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import type { LookupValue } from '../form/lookup';
import LookupField from '../form/LookupField.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type RegionValues = {
    name: Partial<Record<Locale, string | null>>;
    country_id: number | null;
};

/**
 * The form of a region. Moving it to another country with its districts asks first, in the form template.
 */
const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: RegionValues;
    choices: { country: LookupValue | null };
    lookupUrls: { country: string };
}>();

const { t } = useTrans();

const form = useForm<RegionValues>({ ...props.values });

/**
 * The chosen country with its label; the form sends its id.
 */
const country = ref<LookupValue | null>(props.choices.country);

watch(country, (value) => {
    form.country_id = value?.id ?? null;
});
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.geo.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.geo.regions.fields.name')" :errors="form.errors" />
                <FormField id="field-country_id" :label="t('ui.geo.regions.fields.country_id')" required :error="form.errors.country_id">
                    <LookupField v-model="country" :endpoint="lookupUrls.country" :min-length="0" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
