<script setup lang="ts">
import { ToastClose, ToastDescription, ToastRoot } from 'reka-ui';
import { useTrans } from '../../lib/i18n';
import type { PauseReason, Toast, ToastTone } from '../../lib/toasts';
import Button from './Button.vue';
import Icon from './Icon.vue';
import type { IconName } from './icons';

const props = defineProps<{
    toast: Toast;
}>();

const emit = defineEmits<{
    dismiss: [];
    pause: [reason: PauseReason];
    resume: [reason: PauseReason];
}>();

const { t } = useTrans();

const tones: Record<ToastTone, { icon: IconName; color: string; urgent: boolean }> = {
    success: { icon: 'circle-check', color: 'text-success-text', urgent: false },
    info: { icon: 'info', color: 'text-info-text', urgent: false },
    warning: { icon: 'triangle-alert', color: 'text-warning-text', urgent: true },
    error: { icon: 'circle-alert', color: 'text-error-text', urgent: true },
};

function closed(open: boolean): void {
    if (!open) {
        emit('dismiss');
    }
}

function leaveFocus(event: FocusEvent): void {
    const target = event.currentTarget as HTMLElement | null;

    if (!target?.contains(event.relatedTarget as Node | null)) {
        emit('resume', 'focus');
    }
}
</script>

<template>
    <ToastRoot
        :open="true"
        :duration="Number.POSITIVE_INFINITY"
        :type="tones[props.toast.tone].urgent ? 'foreground' : 'background'"
        :data-tone="props.toast.tone"
        class="focus-ring flex w-(--layout-toast) max-w-full items-start gap-3 rounded-md border border-border bg-surface-raised py-3 ps-4 pe-2 text-body text-text shadow-3"
        @update:open="closed"
        @pointerenter="emit('pause', 'hover')"
        @pointerleave="emit('resume', 'hover')"
        @focusin="emit('pause', 'focus')"
        @focusout="leaveFocus"
    >
        <Icon :name="tones[props.toast.tone].icon" class="mt-half" :class="tones[props.toast.tone].color" />
        <ToastDescription class="min-w-0 flex-1 break-words">
            <span class="sr-only">{{ t(`ui.toasts.tones.${props.toast.tone}`) }}: </span>{{ props.toast.message }}
        </ToastDescription>
        <ToastClose as-child>
            <Button variant="quiet" size="compact" icon="x" :label="t('ui.toasts.close')" />
        </ToastClose>
    </ToastRoot>
</template>
