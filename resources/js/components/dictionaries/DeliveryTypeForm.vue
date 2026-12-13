<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import FormField from '../form/FormField.vue';
import TextInput from '../form/TextInput.vue';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type DeliveryTypeValues = {
    name: Partial<Record<Locale, string | null>>;
    code: string | null;
};

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: DeliveryTypeValues;
    /**
     * The code of a saved delivery type never changes.
     */
    codeLocked: boolean;
}>();

const { t } = useTrans();

const form = useForm<DeliveryTypeValues>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.dictionaries.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.dictionaries.delivery_types.fields.name')" :errors="form.errors" />
                <FormField
                    id="field-code"
                    :label="t('ui.dictionaries.delivery_types.fields.code')"
                    required
                    :hint="codeLocked ? t('ui.dictionaries.hints.code_locked') : t('ui.dictionaries.delivery_types.hints.code')"
                    :error="form.errors.code"
                >
                    <TextInput v-model="form.code" :readonly="codeLocked" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
