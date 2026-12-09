<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { useField, useFieldAttributes } from './field';

withDefaults(defineProps<{ disabled?: boolean }>(), { disabled: false });

const enabled = defineModel<boolean>({ default: false });

const fieldAttributes = useFieldAttributes(useField());
</script>

<template>
    <SwitchRoot
        v-bind="fieldAttributes"
        v-model="enabled"
        :disabled="disabled"
        class="focus-ring inline-flex h-5 w-9 shrink-0 items-center rounded-full border border-border-field bg-surface-muted p-half hover:border-text-muted active:bg-surface-active aria-invalid:border-error-border data-[state=checked]:border-primary data-[state=checked]:bg-primary data-disabled:cursor-not-allowed data-disabled:border-border data-disabled:bg-disabled"
    >
        <SwitchThumb
            class="block size-3.5 rounded-full bg-text-muted transition-transform motion-reduce:transition-none data-disabled:bg-text-disabled data-[state=checked]:translate-x-4 data-[state=checked]:bg-text-on-primary"
        />
    </SwitchRoot>
</template>
