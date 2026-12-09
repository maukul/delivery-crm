<script setup lang="ts">
import { SelectContent, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectRoot, SelectTrigger, SelectValue, SelectViewport } from 'reka-ui';
import { useTrans } from '../../lib/i18n';
import Icon from '../ui/Icon.vue';
import { controlClasses, useField, useFieldAttributes } from './field';

export type SelectOption = {
    value: string;
    label: string;
    disabled?: boolean;
};

withDefaults(
    defineProps<{
        /**
         * Up to fifteen known choices.
         */
        options: SelectOption[];
        disabled?: boolean;
        placeholder?: string;
    }>(),
    { disabled: false, placeholder: undefined },
);

const selected = defineModel<string | null>({ default: null });

const { t } = useTrans();

const fieldAttributes = useFieldAttributes(useField());
</script>

<template>
    <SelectRoot v-model="selected" :disabled="disabled">
        <SelectTrigger
            v-bind="fieldAttributes"
            class="flex h-8 items-center justify-between gap-2 text-start data-placeholder:text-text-muted"
            :class="controlClasses"
        >
            <SelectValue :placeholder="placeholder ?? t('ui.fields.selectPlaceholder')" class="truncate" />
            <Icon name="chevron-down" class="text-text-muted" />
        </SelectTrigger>
        <SelectPortal>
            <SelectContent
                position="popper"
                :side-offset="4"
                class="z-30 max-h-(--reka-select-content-available-height) min-w-(--reka-select-trigger-width) overflow-hidden rounded-md border border-border bg-surface-raised p-1 shadow-2"
            >
                <SelectViewport>
                    <SelectItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :disabled="option.disabled"
                        class="focus-ring-inset flex h-8 cursor-default items-center gap-2 rounded-sm px-2 text-body text-text outline-none select-none data-disabled:text-text-disabled data-highlighted:bg-surface-hover"
                    >
                        <SelectItemText class="flex-1 truncate">{{ option.label }}</SelectItemText>
                        <SelectItemIndicator>
                            <Icon name="check" class="text-primary" />
                        </SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
