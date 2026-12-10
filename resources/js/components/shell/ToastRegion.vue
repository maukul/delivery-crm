<script setup lang="ts">
import { ToastProvider, ToastViewport } from 'reka-ui';
import { useTrans } from '../../lib/i18n';
import { toasts, type ToastQueue } from '../../lib/toasts';
import Toast from '../ui/Toast.vue';

const props = withDefaults(
    defineProps<{
        /**
         * The queue to show; the shared admin queue by default.
         */
        queue?: ToastQueue;
    }>(),
    { queue: () => toasts },
);

const { t } = useTrans();
</script>

<template>
    <!--
        The queue owns the timers, so the provider never closes a message by itself.
        Each message is moved into the list when it appears, in an order that depends on how the
        page was updated, so the place on screen comes from the queue: the newest message on top.
    -->
    <ToastProvider :duration="Number.POSITIVE_INFINITY" disable-hover-pause disable-window-blur-pause swipe-direction="right" :label="t('ui.toasts.region')">
        <Toast
            v-for="(toast, index) in props.queue.visible.value"
            :key="toast.id"
            :toast="toast"
            :style="{ order: index }"
            @dismiss="props.queue.dismiss(toast.id)"
            @pause="(reason) => props.queue.pause(toast.id, reason)"
            @resume="(reason) => props.queue.resume(toast.id, reason)"
        />
        <ToastViewport class="fixed top-0 right-0 z-40 flex max-w-full flex-col gap-2 p-4 outline-none" />
    </ToastProvider>
</template>
