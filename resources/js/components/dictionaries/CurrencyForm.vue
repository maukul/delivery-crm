<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import NumberInput from '../form/NumberInput.vue';
import Switch from '../form/Switch.vue';
import TextInput from '../form/TextInput.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type CurrencyValues = {
    name: Partial<Record<Locale, string | null>>;
    code: string | null;
    rate: number | string | null;
    is_active: boolean;
};

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: CurrencyValues;
    /**
     * The code of a saved currency never changes.
     */
    codeLocked: boolean;
    /**
     * The hryvnia: its rate is always one and it is always active.
     */
    isBase: boolean;
}>();

const { t } = useTrans();

const form = useForm<CurrencyValues>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.dictionaries.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.dictionaries.currencies.fields.name')" :errors="form.errors" />
                <FormField
                    id="field-code"
                    :label="t('ui.dictionaries.currencies.fields.code')"
                    required
                    :hint="codeLocked ? t('ui.dictionaries.hints.code_locked') : t('ui.dictionaries.currencies.hints.code')"
                    :error="form.errors.code"
                >
                    <TextInput v-model="form.code" :readonly="codeLocked" />
                </FormField>
                <FormField
                    id="field-rate"
                    :label="t('ui.dictionaries.currencies.fields.rate')"
                    required
                    :hint="isBase ? t('ui.dictionaries.currencies.base_rate') : t('ui.dictionaries.currencies.hints.rate')"
                    :error="form.errors.rate"
                >
                    <NumberInput v-model="form.rate" currency="UAH" :readonly="isBase" />
                </FormField>
                <FormField
                    id="field-is-active"
                    :label="t('ui.dictionaries.currencies.fields.is_active')"
                    layout="inline"
                    :hint="isBase ? t('ui.dictionaries.currencies.base_active') : t('ui.dictionaries.currencies.hints.is_active')"
                    :error="form.errors.is_active"
                >
                    <Switch v-model="form.is_active" :disabled="isBase" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
