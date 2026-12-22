<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';
import TranslationField from '../form/TranslationField.vue';
import FormTemplate from '../templates/FormTemplate.vue';
import Panel from '../ui/Panel.vue';

export type StreetTypeValues = {
    name: Partial<Record<Locale, string | null>>;
    short_name: Partial<Record<Locale, string | null>>;
};

const props = defineProps<{
    title: string;
    method: 'post' | 'put';
    action: string;
    listUrl: string;
    values: StreetTypeValues;
}>();

const { t } = useTrans();

const form = useForm<StreetTypeValues>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :breadcrumbs="[{ label: title }]" :form="form" :method="method" :action="action" :list-url="listUrl">
        <Panel :title="t('ui.geo.groups.main')">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.name" name="name" :label="t('ui.geo.street_types.fields.name')" :max-length="100" :errors="form.errors" />
                <TranslationField
                    v-model="form.short_name"
                    name="short_name"
                    :label="t('ui.geo.street_types.fields.short_name')"
                    :hint="t('ui.geo.street_types.hints.short_name')"
                    :max-length="20"
                    :errors="form.errors"
                />
            </div>
        </Panel>
    </FormTemplate>
</template>
