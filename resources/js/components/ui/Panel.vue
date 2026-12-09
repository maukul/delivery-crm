<script setup lang="ts">
import { useId } from 'vue';

withDefaults(
    defineProps<{
        title?: string;
        /**
         * Heading level of the title within the page outline.
         */
        level?: 2 | 3;
        /**
         * Body without padding, for a table that runs to the edges.
         */
        flush?: boolean;
    }>(),
    { title: undefined, level: 2, flush: false },
);

defineSlots<{
    default?: () => unknown;
    /**
     * Actions on the right of the title.
     */
    actions?: () => unknown;
    footer?: () => unknown;
}>();

const titleId = useId();
</script>

<template>
    <section :aria-labelledby="title ? titleId : undefined" class="rounded-md border border-border bg-surface">
        <header v-if="title || $slots.actions" class="flex min-h-10 items-center justify-between gap-2 border-b border-border px-4 py-2">
            <component :is="`h${level}`" v-if="title" :id="titleId" class="min-w-0 text-section-title break-words text-text">{{ title }}</component>
            <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2">
                <slot name="actions" />
            </div>
        </header>
        <div :class="flush ? '' : 'p-4'">
            <slot />
        </div>
        <footer v-if="$slots.footer" class="flex items-center justify-end gap-2 rounded-b-md border-t border-border bg-surface-muted px-4 py-3">
            <slot name="footer" />
        </footer>
    </section>
</template>
