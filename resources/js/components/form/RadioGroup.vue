<script setup lang="ts">
import { RadioGroupIndicator, RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed, useId } from 'vue';
import { useField } from './field';

export type RadioOption = {
    value: string;
    label: string;
    disabled?: boolean;
};

withDefaults(
    defineProps<{
        /**
         * Two to five choices.
         */
        options: RadioOption[];
        disabled?: boolean;
    }>(),
    { disabled: false },
);

const selected = defineModel<string | null>({ default: null });

const field = useField();
const groupId = useId();

const groupAttributes = computed(() =>
    field
        ? {
              'aria-labelledby': field.labelId,
              'aria-describedby': field.describedBy.value,
              'aria-invalid': field.invalid.value || undefined,
              'aria-required': field.required.value || undefined,
          }
        : {},
);

/**
 * The first option takes the field id, so links from the error summary land on the group.
 */
function optionId(index: number): string {
    return index === 0 && field ? field.id : `${groupId}-${index}`;
}
</script>

<template>
    <RadioGroupRoot v-bind="groupAttributes" v-model="selected" :disabled="disabled" class="flex flex-col gap-2">
        <div v-for="(option, index) in options" :key="option.value" class="flex items-start gap-2">
            <RadioGroupItem
                :id="optionId(index)"
                :value="option.value"
                :disabled="option.disabled"
                class="group focus-ring mt-half grid size-4 shrink-0 place-items-center rounded-full border border-border-field bg-surface hover:border-text-muted active:bg-surface-active data-disabled:cursor-not-allowed data-disabled:border-border data-disabled:bg-disabled data-[state=checked]:border-primary"
                :class="field?.invalid.value ? 'border-error-border' : ''"
            >
                <RadioGroupIndicator class="block size-2 rounded-full bg-primary group-data-disabled:bg-text-disabled" />
            </RadioGroupItem>
            <label :for="optionId(index)" class="text-body break-words text-text" :class="option.disabled || disabled ? 'text-text-disabled' : ''">
                {{ option.label }}
            </label>
        </div>
    </RadioGroupRoot>
</template>
