<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import NumberInput from '../form/NumberInput.vue';
import RadioGroup, { type RadioOption } from '../form/RadioGroup.vue';
import SelectField, { type SelectOption } from '../form/SelectField.vue';
import Switch from '../form/Switch.vue';
import TextInput from '../form/TextInput.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type ServiceValues = {
    name: Partial<Record<Locale, string | null>>;
    code: string | null;
    scope: string | null;
    currency_id: number | null;
    volumetric_factor: number | string | null;
    show_in_widget: boolean;
    position: number | string | null;
};

export type ServiceOptions = {
    scopes: RadioOption[];
    currencies: { value: number; label: string }[];
};

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: ServiceValues;
    options: ServiceOptions;
    /**
     * The code of a saved service never changes.
     */
    codeLocked: boolean;
}>();

const { t } = useTrans();

/**
 * The select field works with text values; the server takes the id as text too.
 */
const form = useForm({
    ...props.values,
    currency_id: props.values.currency_id === null ? null : String(props.values.currency_id),
});

const currencyOptions = computed<SelectOption[]>(() =>
    props.options.currencies.map((currency) => ({ value: String(currency.value), label: currency.label })),
);
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.dictionaries.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.dictionaries.services.fields.name')" :errors="form.errors" />
                <FormField
                    id="field-code"
                    :label="t('ui.dictionaries.services.fields.code')"
                    required
                    :hint="codeLocked ? t('ui.dictionaries.hints.code_locked') : t('ui.dictionaries.services.hints.code')"
                    :error="form.errors.code"
                >
                    <TextInput v-model="form.code" :readonly="codeLocked" />
                </FormField>
                <FormField id="field-scope" :label="t('ui.dictionaries.services.fields.scope')" required layout="group" :error="form.errors.scope">
                    <RadioGroup v-model="form.scope" :options="options.scopes" />
                </FormField>
                <FormField id="field-currency" :label="t('ui.dictionaries.services.fields.currency')" required :error="form.errors.currency_id">
                    <SelectField v-model="form.currency_id" :options="currencyOptions" />
                </FormField>
                <FormField
                    id="field-volumetric-factor"
                    :label="t('ui.dictionaries.services.fields.volumetric_factor')"
                    required
                    :hint="t('ui.dictionaries.services.hints.volumetric_factor')"
                    :error="form.errors.volumetric_factor"
                >
                    <NumberInput v-model="form.volumetric_factor" unit="kg/m3" />
                </FormField>
                <FormField
                    id="field-position"
                    :label="t('ui.dictionaries.services.fields.position')"
                    required
                    :hint="t('ui.dictionaries.services.hints.position')"
                    :error="form.errors.position"
                >
                    <NumberInput v-model="form.position" />
                </FormField>
                <FormField
                    id="field-show-in-widget"
                    :label="t('ui.dictionaries.services.fields.show_in_widget')"
                    layout="inline"
                    :hint="t('ui.dictionaries.services.hints.show_in_widget')"
                    :error="form.errors.show_in_widget"
                >
                    <Switch v-model="form.show_in_widget" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
