<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import type { LookupValue } from '../form/lookup';
import LookupField from '../form/LookupField.vue';
import type { PostalCodeRow } from '../form/postal-codes';
import PostalCodesField from '../form/PostalCodesField.vue';
import StringListField from '../form/StringListField.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

type Translated = Partial<Record<Locale, string | null>>;

export type SettlementValues = {
    name: Translated;
    kind: Translated;
    kind_short: Translated;
    country_id: number | null;
    region_id: number | null;
    district_id: number | null;
    aliases: string[];
    postal_codes: PostalCodeRow[];
};

export type SettlementChoices = {
    country: LookupValue | null;
    region: LookupValue | null;
    district: LookupValue | null;
};

/**
 * The most alternative names and postal codes of a settlement, as the server accepts them.
 */
const MAX_ALIASES = 20;
const MAX_POSTAL_CODES = 50;

/**
 * The form of a settlement with its alternative names and postal codes. The region is chosen within the
 * country and the district within the region; changing a parent clears the ones below it. Moving a
 * settlement with streets asks first, in the form template.
 */
const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: SettlementValues;
    choices: SettlementChoices;
    lookupUrls: { country: string; region: string; district: string };
}>();

const { t } = useTrans();

const form = useForm<SettlementValues>({ ...props.values });

/**
 * The chosen parents with their labels; the form sends their ids.
 */
const country = ref<LookupValue | null>(props.choices.country);
const region = ref<LookupValue | null>(props.choices.region);
const district = ref<LookupValue | null>(props.choices.district);

watch(country, (value) => {
    form.country_id = value?.id ?? null;
});

watch(region, (value) => {
    form.region_id = value?.id ?? null;
});

watch(district, (value) => {
    form.district_id = value?.id ?? null;
});
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.geo.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.geo.settlements.fields.name')" :max-length="255" :errors="form.errors" />
                <TranslationField v-model="form.kind" name="kind" :label="t('ui.geo.settlements.fields.kind')" :required="[]" :max-length="100" :errors="form.errors" />
                <TranslationField
                    v-model="form.kind_short"
                    name="kind_short"
                    :label="t('ui.geo.settlements.fields.kind_short')"
                    :required="[]"
                    :max-length="20"
                    :errors="form.errors"
                />
            </div>
        </Panel>
        <Panel :title="t('ui.geo.groups.location')">
            <div class="flex flex-col gap-4">
                <FormField id="field-country_id" :label="t('ui.geo.settlements.fields.country_id')" required :error="form.errors.country_id">
                    <LookupField v-model="country" :endpoint="lookupUrls.country" :min-length="0" />
                </FormField>
                <FormField id="field-region_id" :label="t('ui.geo.settlements.fields.region_id')" :error="form.errors.region_id">
                    <LookupField v-model="region" :endpoint="lookupUrls.region" :constraints="{ country: country?.id }" :disabled="country === null" />
                </FormField>
                <FormField
                    id="field-district_id"
                    :label="t('ui.geo.settlements.fields.district_id')"
                    :hint="t('ui.geo.settlements.hints.district_id')"
                    :error="form.errors.district_id"
                >
                    <LookupField v-model="district" :endpoint="lookupUrls.district" :constraints="{ region: region?.id }" :disabled="region === null" />
                </FormField>
            </div>
        </Panel>
        <Panel :title="t('ui.geo.groups.parts')">
            <div class="flex flex-col gap-6">
                <StringListField
                    v-model="form.aliases"
                    name="aliases"
                    :label="t('ui.geo.settlements.fields.aliases')"
                    :hint="t('ui.geo.settlements.hints.aliases')"
                    :add-label="t('ui.geo.settlements.addAlias')"
                    :max="MAX_ALIASES"
                    :errors="form.errors"
                />
                <PostalCodesField
                    v-model="form.postal_codes"
                    name="postal_codes"
                    :label="t('ui.geo.settlements.fields.postal_codes')"
                    :hint="t('ui.geo.settlements.hints.postal_codes')"
                    :max="MAX_POSTAL_CODES"
                    :errors="form.errors"
                />
            </div>
        </Panel>
    </FormTemplate>
</template>
