<script setup lang="ts">
import { TooltipContent, TooltipPortal, TooltipRoot, TooltipTrigger } from 'reka-ui';

withDefaults(
    defineProps<{
        /**
         * The name of an icon-only control or the full text of a shortened one; plain text only.
         */
        text: string;
        side?: 'top' | 'right' | 'bottom' | 'left';
        /**
         * Open from the start, for the showcase.
         */
        defaultOpen?: boolean;
        /**
         * Render only the control, without a tooltip.
         */
        disabled?: boolean;
    }>(),
    { side: 'top', defaultOpen: false, disabled: false },
);
</script>

<template>
    <TooltipRoot :default-open="defaultOpen" :disabled="disabled">
        <TooltipTrigger as-child>
            <slot />
        </TooltipTrigger>
        <TooltipPortal>
            <TooltipContent
                :side="side"
                :side-offset="4"
                class="z-50 max-w-70 rounded-sm border border-border-field bg-surface-raised px-2 py-1 text-small text-text shadow-2"
            >
                {{ text }}
            </TooltipContent>
        </TooltipPortal>
    </TooltipRoot>
</template>
