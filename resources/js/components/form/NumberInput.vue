<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue';
import type { Unit } from '../../lib/format';
import { useTrans } from '../../lib/i18n';
import { formatNumberInput, parseNumberInput } from '../../lib/number-input';
import { calculatedClasses, controlClasses, useField, useFieldAttributes } from './field';

const props = withDefaults(
    defineProps<{
        /**
         * A unit shown inside the field; it is part of the accessible name, not of the value.
         */
        unit?: Unit;
        /**
         * A currency code shown inside the field instead of a unit, such as `UAH`.
         */
        currency?: string;
        disabled?: boolean;
        readonly?: boolean;
    }>(),
    { unit: undefined, currency: undefined, disabled: false, readonly: false },
);

/**
 * The number, null for an empty field, or the typed text when it is not a number, so the form keeps it.
 */
const value = defineModel<number | string | null>({ default: null });

const { t, locale } = useTrans();
const field = useField();
const fieldAttributes = useFieldAttributes(field);

const unitId = useId();
const focused = ref(false);
const text = ref<string>(shown(value.value));

const unitText = computed<string | null>(() => {
    if (props.currency) {
        return props.currency === 'UAH' && locale.value !== 'en' ? '₴' : props.currency;
    }

    return props.unit ? t(`ui.units.${props.unit}`) : null;
});

/**
 * The text for a value: numbers, also as the decimal strings the server sends (`"12.50"`), in the
 * format of the language; text that is not a number as it was typed.
 */
function shown(current: number | string | null): string {
    const number = typeof current === 'string' ? parseNumberInput(current) : current;

    return typeof number === 'number' ? formatNumberInput(number, locale.value) : typeof current === 'string' ? current : '';
}

function commit(): void {
    focused.value = false;

    const parsed = parseNumberInput(text.value);

    if (parsed === 'invalid') {
        value.value = text.value;
        field?.setLocalError(t('ui.fields.numberFormat'));

        return;
    }

    value.value = parsed;
    text.value = shown(parsed);
    field?.setLocalError(null);
}

/**
 * A value set from outside, such as a reset of the form, replaces the text and any format error.
 */
watch(value, (current) => {
    if (!focused.value && current !== text.value) {
        text.value = shown(current);
        field?.setLocalError(null);
    }
});

watch(locale, () => {
    if (!focused.value) {
        text.value = shown(value.value);
    }
});
</script>

<template>
    <div class="flex w-full">
        <input
            v-bind="fieldAttributes"
            v-model="text"
            type="text"
            inputmode="decimal"
            autocomplete="off"
            :disabled="disabled"
            :readonly="readonly"
            :aria-labelledby="unitText && field ? `${field.labelId} ${unitId}` : undefined"
            class="h-8 min-w-0 text-end tabular-nums"
            :class="[controlClasses, calculatedClasses, unitText ? 'rounded-e-none' : '']"
            @focus="focused = true"
            @blur="commit"
        />
        <span
            v-if="unitText"
            :id="unitId"
            class="inline-flex h-8 shrink-0 items-center rounded-e-sm border border-s-0 border-border-field bg-surface-muted px-2 text-body text-text-muted"
        >
            {{ unitText }}
        </span>
    </div>
</template>
