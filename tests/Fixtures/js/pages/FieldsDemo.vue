<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import FormField from '../../../../resources/js/components/form/FormField.vue';
import TextInput from '../../../../resources/js/components/form/TextInput.vue';
import TranslationField from '../../../../resources/js/components/form/TranslationField.vue';
import FormTemplate from '../../../../resources/js/components/templates/FormTemplate.vue';
import Panel from '../../../../resources/js/components/ui/Panel.vue';
import type { Locale } from '../../../../resources/js/types';

type Values = {
    title: Partial<Record<Locale, string | null>>;
    note: string | null;
};

const props = defineProps<{
    title: string;
    action: string;
    listUrl: string;
    values: Values;
    texts: {
        groups: { texts: string };
        fields: { title: string; note: string };
    };
}>();

const form = useForm<Values>({ ...props.values });
</script>

<template>
    <FormTemplate :title="title" :form="form" method="put" :action="action" :list-url="listUrl">
        <Panel :title="texts.groups.texts">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.title" name="title" :label="texts.fields.title" :required="['uk', 'en']" :max-length="255" :errors="form.errors" />
                <FormField id="field-note" :label="texts.fields.note" required :error="form.errors.note">
                    <TextInput v-model="form.note" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
