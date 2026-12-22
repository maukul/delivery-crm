<script setup lang="ts">
import { computed } from 'vue';
import type { PostalCodeRow } from '../../../../components/form/postal-codes';
import GeoField from '../../../../components/geo/GeoField.vue';
import GeoRecordPage from '../../../../components/geo/GeoRecordPage.vue';
import type { HistoryEvent } from '../../../../components/ui/ChangeHistory.vue';
import { useTrans } from '../../../../lib/i18n';
import type { Locale } from '../../../../types';

type Translated = Partial<Record<Locale, string>>;

const props = defineProps<{
    title: string;
    settlement: {
        name: Translated;
        kind: Translated | null;
        kind_short: Translated | null;
        country: string;
        region: string | null;
        district: string | null;
        aliases: string[];
        postal_codes: PostalCodeRow[];
    };
    history: HistoryEvent[];
    abilities: { update: boolean; delete: boolean };
    editUrl: string;
    destroyUrl: string;
    listUrl: string;
}>();

const { t } = useTrans();

const aliases = computed<string | null>(() => (props.settlement.aliases.length > 0 ? props.settlement.aliases.join(', ') : null));

/**
 * The codes in their order, the primary one marked: «07400 (основний), 07401».
 */
const postalCodes = computed<string | null>(() =>
    props.settlement.postal_codes.length > 0
        ? props.settlement.postal_codes.map((row) => (row.primary ? t('ui.geo.settlements.primaryCode', { code: row.code }) : row.code)).join(', ')
        : null,
);
</script>

<template>
    <GeoRecordPage :title="title" :list-url="listUrl" :edit-url="editUrl" :destroy-url="destroyUrl" :abilities="abilities" :history="history">
        <GeoField :label="t('ui.geo.settlements.fields.name')" :value="settlement.name" />
        <GeoField :label="t('ui.geo.settlements.fields.kind')" :value="settlement.kind" />
        <GeoField :label="t('ui.geo.settlements.fields.kind_short')" :value="settlement.kind_short" />
        <GeoField :label="t('ui.geo.settlements.fields.country_id')" :value="settlement.country" />
        <GeoField :label="t('ui.geo.settlements.fields.region_id')" :value="settlement.region" />
        <GeoField :label="t('ui.geo.settlements.fields.district_id')" :value="settlement.district" />
        <GeoField :label="t('ui.geo.settlements.fields.aliases')" :value="aliases" />
        <GeoField :label="t('ui.geo.settlements.fields.postal_codes')" :value="postalCodes" mono />
    </GeoRecordPage>
</template>
