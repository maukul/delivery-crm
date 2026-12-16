<script setup lang="ts">
import GeoField from '../../../../components/geo/GeoField.vue';
import GeoRecordPage from '../../../../components/geo/GeoRecordPage.vue';
import type { HistoryEvent } from '../../../../components/ui/ChangeHistory.vue';
import { useTrans } from '../../../../lib/i18n';
import type { Locale } from '../../../../types';

defineProps<{
    title: string;
    country: { name: Partial<Record<Locale, string>>; code: string };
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
        <GeoField :label="t('ui.geo.countries.fields.name')" :value="country.name" />
        <GeoField :label="t('ui.geo.countries.fields.code')" :value="country.code" mono />
    </GeoRecordPage>
</template>
