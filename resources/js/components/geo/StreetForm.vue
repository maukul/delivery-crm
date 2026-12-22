<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import type { LookupValue } from '../form/lookup';
import LookupField from '../form/LookupField.vue';
import TextInput from '../form/TextInput.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type StreetValues = {
    name: Partial<Record<Locale, string | null>>;
    settlement_id: number | null;
    street_type_id: number | null;
    postal_code: string | null;
};

export type StreetChoices = { settlement: LookupValue | null; type: LookupValue | null };

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: StreetValues;
    choices: StreetChoices;
    lookupUrls: { settlement: string; type: string };
}>();

const { t } = useTrans();

const form = useForm<StreetValues>({ ...props.values });

/**
 * The chosen settlement and type with their labels; the form sends their ids.
 */
const settlement = ref<LookupValue | null>(props.choices.settlement);
const type = ref<LookupValue | null>(props.choices.type);

watch(settlement, (value) => {
    form.settlement_id = value?.id ?? null;
});

watch(type, (value) => {
    form.street_type_id = value?.id ?? null;
});
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.geo.groups.main')">
            <div class="flex flex-col gap-4">
                <FormField id="field-settlement_id" :label="t('ui.geo.streets.fields.settlement_id')" required :error="form.errors.settlement_id">
                    <LookupField v-model="settlement" :endpoint="lookupUrls.settlement" />
                </FormField>
                <FormField id="field-street_type_id" :label="t('ui.geo.streets.fields.street_type_id')" :error="form.errors.street_type_id">
                    <LookupField v-model="type" :endpoint="lookupUrls.type" :min-length="0" />
                </FormField>
                <TranslationField v-model="form.name" name="name" :label="t('ui.geo.streets.fields.name')" :max-length="255" :errors="form.errors" />
                <FormField
                    id="field-postal_code"
                    :label="t('ui.geo.streets.fields.postal_code')"
                    :hint="t('ui.geo.streets.hints.postal_code')"
                    :error="form.errors.postal_code"
                >
                    <TextInput v-model="form.postal_code" class="font-mono" autocomplete="off" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
