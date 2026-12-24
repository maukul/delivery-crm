<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '../../../../resources/js/components/form/FormField.vue';
import type { LookupValue } from '../../../../resources/js/components/form/lookup';
import LookupField from '../../../../resources/js/components/form/LookupField.vue';
import TextInput from '../../../../resources/js/components/form/TextInput.vue';
import QuickCreateSettlementDialog from '../../../../resources/js/components/geo/QuickCreateSettlementDialog.vue';
import AdminPage from '../../../../resources/js/components/templates/AdminPage.vue';
import Button from '../../../../resources/js/components/ui/Button.vue';
import { useTrans } from '../../../../resources/js/lib/i18n';

/**
 * A form of another section that chooses places from the geography reference books.
 */
const props = defineProps<{
    title: string;
    action: string;
    settlement: LookupValue | null;
    /**
     * Where a missing settlement is added; null without the permission.
     */
    addSettlementUrl: string | null;
}>();

const { t } = useTrans();

const form = useForm<{ country: LookupValue | null; region: LookupValue | null; district: LookupValue | null; settlement: LookupValue | null; note: string }>({
    country: null,
    region: null,
    district: null,
    settlement: props.settlement,
    note: '',
});

const lookupUrls = { country: '/admin/geo/lookup/countries', region: '/admin/geo/lookup/regions', district: '/admin/geo/lookup/districts' };
const adding = ref(false);
const newName = ref('');

function add(term: string): void {
    newName.value = term;
    adding.value = true;
}

function submit(): void {
    form.transform((values) => ({ ...values, country: values.country?.id ?? null, region: values.region?.id ?? null, district: values.district?.id ?? null, settlement: values.settlement?.id ?? null })).post(
        props.action,
        { preserveScroll: true },
    );
}
</script>

<template>
    <AdminPage :title="title">
        <form class="flex max-w-(--layout-field) flex-col gap-4" novalidate @submit.prevent="submit">
            <FormField id="field-country" label="Country">
                <LookupField v-model="form.country" :endpoint="lookupUrls.country" :min-length="0" />
            </FormField>
            <FormField id="field-region" label="Region">
                <LookupField v-model="form.region" :endpoint="lookupUrls.region" :constraints="{ country: form.country?.id }" />
            </FormField>
            <FormField id="field-district" label="District">
                <LookupField v-model="form.district" :endpoint="lookupUrls.district" :constraints="{ region: form.region?.id }" />
            </FormField>
            <FormField id="field-settlement" label="Settlement">
                <LookupField v-model="form.settlement" endpoint="/admin/geo/lookup/settlements">
                    <template v-if="addSettlementUrl" #empty-action="{ term }">
                        <Button size="compact" icon="plus" data-test="add-settlement" @click="add(term)">{{ t('ui.geo.quickCreate.title') }}</Button>
                    </template>
                </LookupField>
            </FormField>
            <FormField id="field-note" label="Note" required :error="form.errors.note">
                <TextInput v-model="form.note" />
            </FormField>
            <button type="submit" data-test="submit">Save</button>
        </form>
        <QuickCreateSettlementDialog
            v-if="addSettlementUrl"
            v-model:open="adding"
            :action="addSettlementUrl"
            :lookup-urls="lookupUrls"
            :name="newName"
            :country="form.country"
            :region="form.region"
            :district="form.district"
            @choose="form.settlement = $event"
        />
    </AdminPage>
</template>
