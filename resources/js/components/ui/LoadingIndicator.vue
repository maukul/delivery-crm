<script setup lang="ts">
import { useTrans } from '../../lib/i18n';
import Icon from './Icon.vue';

withDefaults(
    defineProps<{
        variant?: 'inline' | 'skeleton';
        /**
         * Text next to the indicator; the generic loading text by default.
         */
        label?: string;
        /**
         * Number of placeholder lines of a skeleton.
         */
        lines?: number;
    }>(),
    { variant: 'inline', label: undefined, lines: 3 },
);

const { t } = useTrans();
</script>

<template>
    <span v-if="variant === 'inline'" role="status" class="inline-flex items-center gap-2 text-body text-text-muted">
        <Icon name="loader-circle" class="animate-spin motion-reduce:[animation-duration:3s]" />
        <span>{{ label ?? t('ui.common.loading') }}</span>
    </span>
    <div v-else role="status" class="flex flex-col gap-2">
        <span class="sr-only">{{ label ?? t('ui.common.loading') }}</span>
        <span
            v-for="line in lines"
            :key="line"
            aria-hidden="true"
            class="block h-4 animate-pulse rounded-sm bg-surface-muted motion-reduce:animate-none"
            :class="line === lines && lines > 1 ? 'w-2/3' : 'w-full'"
        />
    </div>
</template>
