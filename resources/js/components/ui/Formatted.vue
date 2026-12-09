<script setup lang="ts">
import { computed } from 'vue';
import { formatDate, formatDateTime, formatMeasure, formatMoney, formatNumber, type Unit } from '../../lib/format';
import { useTrans } from '../../lib/i18n';

type Value = string | number | null | undefined;

const props = defineProps<
    | { kind: 'date' | 'datetime'; value: string | Date | null | undefined }
    | { kind: 'number'; value: Value; maxFractionDigits?: number }
    | { kind: 'money'; value: Value; currency: string }
    | { kind: 'measure'; value: Value; unit: Unit; maxFractionDigits?: number }
>();

const { locale } = useTrans();

const text = computed<string>(() => {
    switch (props.kind) {
        case 'date':
            return formatDate(props.value);
        case 'datetime':
            return formatDateTime(props.value);
        case 'number':
            return formatNumber(props.value, locale.value, { maxFractionDigits: props.maxFractionDigits });
        case 'money':
            return formatMoney(props.value, props.currency, locale.value);
        case 'measure':
            return formatMeasure(props.value, props.unit, locale.value, { maxFractionDigits: props.maxFractionDigits });
    }

    return '';
});

const machineDate = computed<string | undefined>(() => {
    if ((props.kind !== 'date' && props.kind !== 'datetime') || props.value === null || props.value === undefined || props.value === '') {
        return undefined;
    }

    return props.value instanceof Date ? props.value.toISOString() : props.value;
});
</script>

<template>
    <time v-if="machineDate" :datetime="machineDate" class="tabular-nums">{{ text }}</time>
    <span v-else class="tabular-nums">{{ text }}</span>
</template>
