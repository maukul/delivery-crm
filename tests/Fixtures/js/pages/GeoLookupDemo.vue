<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import FormField from '../../../../resources/js/components/form/FormField.vue';
import type { LookupValue } from '../../../../resources/js/components/form/lookup';
import LookupField from '../../../../resources/js/components/form/LookupField.vue';
import TextInput from '../../../../resources/js/components/form/TextInput.vue';
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';

/**
 * A form of another section that chooses places from the geography reference books.
 */
const props = defineProps<{
    title: string;
    action: string;
    settlement: LookupValue | null;
}>();

const form = useForm<{ region: LookupValue | null; district: LookupValue | null; settlement: LookupValue | null; note: string }>({
    region: null,
    district: null,
    settlement: props.settlement,
    note: '',
});

function submit(): void {
    form.transform((values) => ({ ...values, region: values.region?.id ?? null, district: values.district?.id ?? null, settlement: values.settlement?.id ?? null })).post(
        props.action,
        { preserveScroll: true },
    );
}
</script>

<template>
    <AdminPage :title="title">
        <form class="flex max-w-(--layout-field) flex-col gap-4" novalidate @submit.prevent="submit">
            <FormField id="field-region" label="Region">
                <LookupField v-model="form.region" endpoint="/admin/geo/lookup/regions" />
            </FormField>
            <FormField id="field-district" label="District">
                <LookupField v-model="form.district" endpoint="/admin/geo/lookup/districts" :constraints="{ region: form.region?.id }" />
            </FormField>
            <FormField id="field-settlement" label="Settlement">
                <LookupField v-model="form.settlement" endpoint="/admin/geo/lookup/settlements" />
            </FormField>
            <FormField id="field-note" label="Note" required :error="form.errors.note">
                <TextInput v-model="form.note" />
            </FormField>
            <button type="submit" data-test="submit">Save</button>
        </form>
    </AdminPage>
</template>
