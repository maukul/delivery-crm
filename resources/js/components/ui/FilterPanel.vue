<script setup lang="ts">
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';

defineProps<{
    /**
     * Filters in effect; the search by name is not counted.
     */
    activeCount: number;
}>();

const emit = defineEmits<{
    apply: [];
    reset: [];
}>();

defineSlots<{
    /**
     * Filter fields; Enter in any of them applies the filters.
     */
    default: () => unknown;
}>();

const { t, choice } = useTrans();
</script>

<template>
    <form class="flex flex-col gap-3" novalidate @submit.prevent="emit('apply')">
        <div class="grid grid-cols-[repeat(auto-fill,minmax(var(--layout-menu),1fr))] gap-3">
            <slot />
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p role="status" class="flex items-center gap-2 text-small text-text-muted">
                <template v-if="activeCount > 0">
                    <span class="inline-grid size-5 place-items-center rounded-full bg-primary text-caption text-text-on-primary tabular-nums">{{ activeCount }}</span>
                    <span>{{ choice('ui.filters.active', activeCount) }}</span>
                </template>
                <span v-else>{{ t('ui.filters.none') }}</span>
            </p>
            <div class="flex items-center gap-2">
                <Button @click="emit('reset')">{{ t('ui.filters.reset') }}</Button>
                <Button type="submit" variant="primary">{{ t('ui.filters.apply') }}</Button>
            </div>
        </div>
    </form>
</template>
