<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Checkbox from '../../../../resources/js/components/form/Checkbox.vue';
import FormField from '../../../../resources/js/components/form/FormField.vue';
import NumberInput from '../../../../resources/js/components/form/NumberInput.vue';
import RadioGroup from '../../../../resources/js/components/form/RadioGroup.vue';
import SelectField from '../../../../resources/js/components/form/SelectField.vue';
import Switch from '../../../../resources/js/components/form/Switch.vue';
import TextArea from '../../../../resources/js/components/form/TextArea.vue';
import TextInput from '../../../../resources/js/components/form/TextInput.vue';
import TranslationField from '../../../../resources/js/components/form/TranslationField.vue';
import FormTemplate from '../../../../resources/js/components/templates/FormTemplate.vue';
import Panel from '../../../../resources/js/components/ui/Panel.vue';
import type { Locale } from '../../../../resources/js/types';

type Values = {
    title: Partial<Record<Locale, string | null>>;
    note: string | null;
    description: string | null;
    weight: number | string | null;
    kind: string | null;
    fragile: boolean;
    delivery: string | null;
    insured: boolean;
};

type FieldName = Exclude<keyof Values, 'title'> | 'title';

const props = defineProps<{
    title: string;
    action: string;
    listUrl: string;
    values: Values;
    texts: {
        groups: { texts: string; choices: string };
        fields: Record<FieldName, string>;
        options: { letter: string; parcel: string; door: string; depot: string };
    };
}>();

const form = useForm<Values>({ ...props.values });

const kinds = computed(() => [
    { value: 'letter', label: props.texts.options.letter },
    { value: 'parcel', label: props.texts.options.parcel },
]);

const deliveries = computed(() => [
    { value: 'door', label: props.texts.options.door },
    { value: 'depot', label: props.texts.options.depot },
]);
</script>

<template>
    <FormTemplate :title="title" :form="form" method="put" :action="action" :list-url="listUrl">
        <Panel :title="texts.groups.texts">
            <div class="flex flex-col gap-4">
                <TranslationField v-model="form.title" name="title" :label="texts.fields.title" :required="['uk', 'en']" :max-length="255" :errors="form.errors" />
                <FormField id="field-note" :label="texts.fields.note" required :error="form.errors.note">
                    <TextInput v-model="form.note" />
                </FormField>
                <FormField id="field-description" :label="texts.fields.description" required :error="form.errors.description">
                    <TextArea v-model="form.description" />
                </FormField>
                <FormField id="field-weight" :label="texts.fields.weight" required :error="form.errors.weight">
                    <NumberInput v-model="form.weight" unit="kg" />
                </FormField>
            </div>
        </Panel>
        <Panel :title="texts.groups.choices">
            <div class="flex flex-col gap-4">
                <FormField id="field-kind" :label="texts.fields.kind" required :error="form.errors.kind">
                    <SelectField v-model="form.kind" :options="kinds" />
                </FormField>
                <FormField id="field-fragile" :label="texts.fields.fragile" layout="inline" required :error="form.errors.fragile">
                    <Checkbox v-model="form.fragile" />
                </FormField>
                <FormField id="field-delivery" :label="texts.fields.delivery" layout="group" required :error="form.errors.delivery">
                    <RadioGroup v-model="form.delivery" :options="deliveries" />
                </FormField>
                <FormField id="field-insured" :label="texts.fields.insured" layout="inline" required :error="form.errors.insured">
                    <Switch v-model="form.insured" />
                </FormField>
            </div>
        </Panel>
    </FormTemplate>
</template>
