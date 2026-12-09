<script setup lang="ts">
import Icon from './Icon.vue';
import type { IconName } from './icons';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: IconName;
        /**
         * Heading level of the title within the page outline.
         */
        level?: 2 | 3;
    }>(),
    { description: undefined, icon: 'folder', level: 2 },
);

defineSlots<{
    /**
     * What to do next, such as a create or reset button.
     */
    action?: () => unknown;
}>();
</script>

<template>
    <div class="flex flex-col items-center gap-2 px-4 py-12 text-center">
        <Icon :name="icon" :size="32" class="text-text-muted" />
        <component :is="`h${level}`" class="text-section-title text-text">{{ title }}</component>
        <p v-if="description" class="max-w-(--layout-dialog-sm) text-body text-text-muted">{{ description }}</p>
        <div v-if="$slots.action" class="pt-2">
            <slot name="action" />
        </div>
    </div>
</template>
