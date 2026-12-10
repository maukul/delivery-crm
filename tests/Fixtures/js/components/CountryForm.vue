<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import FormField from '../../../../resources/js/components/form/FormField.vue';
import NumberInput from '../../../../resources/js/components/form/NumberInput.vue';
import TextInput from '../../../../resources/js/components/form/TextInput.vue';
import TranslationField from '../../../../resources/js/components/form/TranslationField.vue';
import FormTemplate from '../../../../resources/js/components/templates/FormTemplate.vue';
import type { Breadcrumb } from '../../../../resources/js/components/ui/Breadcrumbs.vue';
import Panel from '../../../../resources/js/components/ui/Panel.vue';
import type { Locale } from '../../../../resources/js/types';

export type CountryValues = {
    name: Partial<Record<Locale, string | null>>;
    code: string | null;
    area: number | string | null;
};

export type CountryTexts = {
    groups: { main: string };
    fields: { name: string; code: string; area: string };
};

const props = defineProps<{
    title: string;
    breadcrumbs: Breadcrumb[];
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: CountryValues;
    texts: CountryTexts;
}>();

const form = useForm<CountryValues>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="breadcrumbs" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="texts.groups.main">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="texts.fields.name" :errors="form.errors" />
                <FormField id="field-code" :label="texts.fields.code" required :error="form.errors.code">
                    <TextInput v-model="form.code" />
                </FormField>
                <FormField id="field-area" :label="texts.fields.area" :error="form.errors.area">
                    <NumberInput v-model="form.area" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
