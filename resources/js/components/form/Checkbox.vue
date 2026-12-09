<script setup lang="ts">
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui';
import Icon from '../ui/Icon.vue';
import { useField, useFieldAttributes } from './field';

withDefaults(defineProps<{ disabled?: boolean }>(), { disabled: false });

const checked = defineModel<boolean>({ default: false });

const fieldAttributes = useFieldAttributes(useField());
</script>

<template>
    <CheckboxRoot
        v-bind="fieldAttributes"
        v-model="checked"
        :disabled="disabled"
        class="focus-ring mt-half grid size-4 shrink-0 place-items-center rounded-xs border border-border-field bg-surface text-text-on-primary hover:border-text-muted active:bg-surface-active aria-invalid:border-error-border aria-invalid:shadow-[0_0_0_1px_var(--color-error-border)] data-[state=checked]:border-primary data-[state=checked]:bg-primary data-disabled:cursor-not-allowed data-disabled:border-border data-disabled:bg-disabled data-disabled:text-text-disabled"
    >
        <CheckboxIndicator>
            <Icon name="check" class="size-3" />
        </CheckboxIndicator>
    </CheckboxRoot>
</template>
