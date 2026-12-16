<script setup lang="ts">
import { computed } from 'vue';
import { useTrans } from '../../lib/i18n';
import type { Locale } from '../../types';

/**
 * One field of a record page inside its description list. A translated value gives a row per
 * filled language; an empty value shows «empty».
 */
const props = defineProps<{
    label: string;
    value: string | null | Partial<Record<Locale, string | null>>;
    mono?: boolean;
}>();

const { t } = useTrans();

const rows = computed<{ key: string; label: string; text: string | null }[]>(() => {
    if (props.value === null || typeof props.value === 'string') {
        return [{ key: 'value', label: props.label, text: props.value }];
    }

    const filled = Object.entries(props.value).filter((entry): entry is [Locale, string] => typeof entry[1] === 'string' && entry[1] !== '');

    return filled.map(([locale, text]) => ({ key: locale, label: `${props.label} · ${t(`ui.locales.${locale}`)}`, text }));
});
</script>

<template>
    <template v-for="row in rows" :key="row.key">
        <dt class="text-text-muted">{{ row.label }}</dt>
        <dd class="min-w-0 break-words text-text" :class="{ 'font-mono text-mono': mono }">
            <template v-if="row.text !== null && row.text !== ''">{{ row.text }}</template>
            <span v-else class="text-text-muted">{{ t('ui.history.emptyValue') }}</span>
        </dd>
    </template>
</template>
