<script setup lang="ts">
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';
import Icon from './Icon.vue';
import type { IconName } from './icons';

type BannerTone = 'warning' | 'error' | 'info';

const props = withDefaults(
    defineProps<{
        tone: BannerTone;
        title?: string;
        /**
         * Show a close button; an error stays until its cause is gone.
         */
        dismissible?: boolean;
    }>(),
    { title: undefined, dismissible: false },
);

const emit = defineEmits<{ dismiss: [] }>();

defineSlots<{
    default?: () => unknown;
    /**
     * A compact secondary action on the right, such as «Retry».
     */
    action?: () => unknown;
}>();

const { t } = useTrans();

const tones: Record<BannerTone, { icon: IconName; box: string; iconColor: string }> = {
    warning: { icon: 'triangle-alert', box: 'border-warning-border bg-warning-bg', iconColor: 'text-warning-text' },
    error: { icon: 'circle-alert', box: 'border-error-border bg-error-bg', iconColor: 'text-error-text' },
    info: { icon: 'info', box: 'border-info-border bg-info-bg', iconColor: 'text-info-text' },
};
</script>

<template>
    <div
        :role="tone === 'error' ? 'alert' : 'status'"
        class="flex items-start gap-3 rounded-md border px-4 py-3 text-body text-text"
        :class="tones[tone].box"
    >
        <Icon :name="tones[tone].icon" class="mt-half" :class="tones[tone].iconColor" />
        <div class="min-w-0 flex-1">
            <p v-if="title" class="text-label">{{ title }}</p>
            <div class="break-words"><slot /></div>
        </div>
        <div v-if="$slots.action" class="shrink-0">
            <slot name="action" />
        </div>
        <Button
            v-if="dismissible && props.tone !== 'error'"
            variant="quiet"
            size="compact"
            icon="x"
            :label="t('ui.common.close')"
            @click="emit('dismiss')"
        />
    </div>
</template>
