<script setup lang="ts">
import GeoField from '../../../../components/geo/GeoField.vue';
import GeoRecordPage from '../../../../components/geo/GeoRecordPage.vue';
import type { HistoryEvent } from '../../../../components/ui/ChangeHistory.vue';
import { useTrans } from '../../../../lib/i18n';
import type { Locale } from '../../../../types';

defineProps<{
    title: string;
    street: { name: Partial<Record<Locale, string>>; type: string | null; settlement: string; postal_code: string | null };
    history: HistoryEvent[];
    abilities: { update: boolean; delete: boolean };
    editUrl: string;
    destroyUrl: string;
    listUrl: string;
}>();

const { t } = useTrans();
</script>

<template>
    <GeoRecordPage :title="title" :list-url="listUrl" :edit-url="editUrl" :destroy-url="destroyUrl" :abilities="abilities" :history="history">
        <GeoField :label="t('ui.geo.streets.fields.name')" :value="street.name" />
        <GeoField :label="t('ui.geo.streets.fields.street_type_id')" :value="street.type" />
        <GeoField :label="t('ui.geo.streets.fields.settlement_id')" :value="street.settlement" />
        <GeoField :label="t('ui.geo.streets.fields.postal_code')" :value="street.postal_code" mono />
    </GeoRecordPage>
</template>
