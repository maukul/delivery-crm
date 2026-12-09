<script setup lang="ts">
import { calculatedClasses, controlClasses, useField, useFieldAttributes } from './field';

withDefaults(
    defineProps<{
        rows?: number;
        disabled?: boolean;
        /**
         * A calculated value: it can be read, focused and copied, but not changed.
         */
        readonly?: boolean;
    }>(),
    { rows: 3, disabled: false, readonly: false },
);

const value = defineModel<string | null>({ default: '' });

const fieldAttributes = useFieldAttributes(useField());
</script>

<template>
    <textarea
        v-bind="fieldAttributes"
        v-model="value"
        :rows="rows"
        :disabled="disabled"
        :readonly="readonly"
        class="field-sizing-content min-h-20 resize-y py-1-half"
        :class="[controlClasses, calculatedClasses]"
    />
</template>
