<script setup lang="ts">
import { calculatedClasses, controlClasses, useField, useFieldAttributes } from './field';

withDefaults(
    defineProps<{
        type?: 'text' | 'email' | 'tel' | 'url' | 'password';
        disabled?: boolean;
        /**
         * A calculated value: it can be read, focused and copied, but not changed.
         */
        readonly?: boolean;
        autocomplete?: string;
    }>(),
    { type: 'text', disabled: false, readonly: false, autocomplete: undefined },
);

const value = defineModel<string | null>({ default: '' });

const fieldAttributes = useFieldAttributes(useField());
</script>

<template>
    <input
        v-bind="fieldAttributes"
        v-model="value"
        :type="type"
        :disabled="disabled"
        :readonly="readonly"
        :autocomplete="autocomplete"
        class="h-8"
        :class="[controlClasses, calculatedClasses]"
    />
</template>
