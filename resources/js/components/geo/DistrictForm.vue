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

export type DistrictValues = {
    name: Partial<Record<Locale, string | null>>;
    region_id: number | null;
};

/**
 * The form of a district; its country is the one of its region. Moving it to another region with its
 * settlements asks first, in the form template.
 */
const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: DistrictValues;
    choices: { region: LookupValue | null };
    lookupUrls: { region: string };
}>();

const { t } = useTrans();

const form = useForm<DistrictValues>({ ...props.values });

/**
 * The chosen region with its label; the form sends its id.
 */
const region = ref<LookupValue | null>(props.choices.region);

watch(region, (value) => {
    form.region_id = value?.id ?? null;
});
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.geo.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.geo.districts.fields.name')" :errors="form.errors" />
                <FormField id="field-region_id" :label="t('ui.geo.districts.fields.region_id')" required :error="form.errors.region_id">
                    <LookupField v-model="region" :endpoint="lookupUrls.region" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
