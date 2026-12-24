<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import FormField from '../form/FormField.vue';
import type { LookupItem, LookupValue } from '../form/lookup';
import LookupField from '../form/LookupField.vue';
import TextInput from '../form/TextInput.vue';
import Banner from '../ui/Banner.vue';
import Button from '../ui/Button.vue';
import Dialog from '../ui/Dialog.vue';
import { sendSettlement, type SettlementSender } from './quick-create';

/**
 * A short form that adds a settlement missing from a lookup, without leaving the form it is chosen in.
 * It starts with the text typed in the lookup and the place chosen in that form. A settlement that
 * already exists is offered instead of a duplicate.
 */
const props = withDefaults(
    defineProps<{
        /**
         * The address that creates the settlement.
         */
        action: string;
        lookupUrls: { country: string; region: string; district: string };
        name?: string;
        country?: LookupValue | null;
        region?: LookupValue | null;
        district?: LookupValue | null;
        /**
         * Answers instead of the server, for stories.
         */
        sender?: SettlementSender;
    }>(),
    { name: '', country: null, region: null, district: null, sender: sendSettlement },
);

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    /**
     * The new settlement, or the existing one chosen instead of a duplicate.
     */
    choose: [settlement: LookupItem];
}>();

const { t } = useTrans();

const name = ref('');
const country = ref<LookupValue | null>(null);
const region = ref<LookupValue | null>(null);
const district = ref<LookupValue | null>(null);
const postalCode = ref('');

const processing = ref(false);
const errors = ref<Record<string, string>>({});
const duplicate = ref<LookupItem | null>(null);
const failure = ref<string | null>(null);

const fields = useTemplateRef<HTMLElement>('fields');

const nameError = computed<string | undefined>(() => errors.value['name.uk'] ?? errors.value.name);

/**
 * Fields with their errors, in the order of the form.
 */
const fieldErrors = computed<[id: string, error: string | undefined][]>(() => [
    ['quick-settlement-name', nameError.value],
    ['quick-settlement-country_id', errors.value.country_id],
    ['quick-settlement-region_id', errors.value.region_id],
    ['quick-settlement-district_id', errors.value.district_id],
    ['quick-settlement-postal_code', errors.value.postal_code],
]);

function clearResult(): void {
    errors.value = {};
    duplicate.value = null;
    failure.value = null;
}

watch(
    open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        name.value = props.name;
        country.value = props.country;
        region.value = props.region;
        district.value = props.district;
        postalCode.value = '';
        clearResult();
    },
    { immediate: true },
);

/**
 * The existing settlement was found for other values.
 */
watch([name, country, region, district], () => {
    duplicate.value = null;
});

function choose(settlement: LookupItem): void {
    open.value = false;
    emit('choose', settlement);
}

function failureText(status: number | null): string {
    if (status === null) {
        return t('ui.errors.network');
    }

    if (status === 419) {
        return `${t('ui.errors.419.description')} ${t('ui.errors.419.action')}`;
    }

    return status === 403 ? t('ui.geo.quickCreate.forbidden') : t('ui.geo.quickCreate.failed');
}

/**
 * The banner is above the fields, so in a low window it may be scrolled out of view.
 */
async function showFailure(status: number | null): Promise<void> {
    failure.value = failureText(status);
    await nextTick();
    fields.value?.scrollIntoView({ block: 'start' });
}

async function submit(): Promise<void> {
    clearResult();
    // The fields cannot change until the answer comes; focus waits for it on the button.
    fields.value?.closest('form')?.querySelector<HTMLElement>('[data-dialog-confirm]')?.focus();
    processing.value = true;

    const result = await props.sender(props.action, {
        name: { uk: name.value },
        country_id: country.value?.id ?? null,
        region_id: region.value?.id ?? null,
        district_id: district.value?.id ?? null,
        postal_code: postalCode.value,
    });

    processing.value = false;

    if (result.type === 'created') {
        choose(result.item);
    } else if (result.type === 'duplicate') {
        duplicate.value = result.item;
        await nextTick();
        fields.value?.querySelector<HTMLElement>('[data-quick-choose]')?.focus();
    } else if (result.type === 'failed') {
        await showFailure(result.status);
    } else {
        errors.value = result.errors;
        await nextTick();

        const invalid = fieldErrors.value.find(([, error]) => error !== undefined);

        if (invalid) {
            document.getElementById(invalid[0])?.focus();
        } else {
            await showFailure(422);
        }
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        variant="form"
        :title="t('ui.geo.quickCreate.title')"
        :confirm-label="t('ui.geo.quickCreate.confirm')"
        :processing-label="t('ui.geo.quickCreate.processing')"
        :processing="processing"
        @confirm="submit"
    >
        <div ref="fields" class="flex flex-col gap-3">
            <Banner v-if="failure" tone="error">{{ failure }}</Banner>
            <Banner v-if="duplicate" tone="warning" data-quick-duplicate>
                {{ t('ui.geo.quickCreate.duplicate', { label: duplicate.label }) }}
                <template #action>
                    <Button size="compact" data-quick-choose @click="choose(duplicate)">{{ t('ui.geo.quickCreate.choose') }}</Button>
                </template>
            </Banner>
            <FormField id="quick-settlement-name" :label="t('ui.geo.quickCreate.name')" required :error="nameError">
                <TextInput v-model="name" autocomplete="off" :disabled="processing" />
            </FormField>
            <FormField id="quick-settlement-country_id" :label="t('ui.geo.settlements.fields.country_id')" required :error="errors.country_id">
                <LookupField v-model="country" :endpoint="lookupUrls.country" :min-length="0" :disabled="processing" />
            </FormField>
            <FormField id="quick-settlement-region_id" :label="t('ui.geo.settlements.fields.region_id')" :error="errors.region_id">
                <LookupField v-model="region" :endpoint="lookupUrls.region" :constraints="{ country: country?.id }" :disabled="processing || country === null" />
            </FormField>
            <FormField id="quick-settlement-district_id" :label="t('ui.geo.settlements.fields.district_id')" :error="errors.district_id">
                <LookupField v-model="district" :endpoint="lookupUrls.district" :constraints="{ region: region?.id }" :disabled="processing || region === null" />
            </FormField>
            <FormField id="quick-settlement-postal_code" :label="t('ui.geo.quickCreate.postal_code')" :error="errors.postal_code">
                <TextInput v-model="postalCode" autocomplete="off" :disabled="processing" />
            </FormField>
        </div>
    </Dialog>
</template>
