<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, ref, useTemplateRef } from 'vue';
import { useTrans } from '../../lib/i18n';

/**
 * The bar appears only for visits longer than this, so quick visits do not flash it.
 */
const SHOW_AFTER_MS = 150;

const { t } = useTrans();

const visible = ref(false);
const progress = ref(0);
const bar = useTemplateRef<HTMLElement>('bar');

let showTimer: ReturnType<typeof setTimeout> | undefined;
let hideTimer: ReturnType<typeof setTimeout> | undefined;

function start(): void {
    clearTimeout(hideTimer);
    clearTimeout(showTimer);

    showTimer = setTimeout(async () => {
        progress.value = 0;
        visible.value = true;

        await nextTick();

        // Read the layout once at zero width, so the growth to 80% is animated.
        void bar.value?.offsetWidth;
        progress.value = 80;
    }, SHOW_AFTER_MS);
}

function finish(): void {
    clearTimeout(showTimer);

    if (!visible.value) {
        return;
    }

    progress.value = 100;
    hideTimer = setTimeout(() => {
        visible.value = false;
    }, 200);
}

const stopListening = [router.on('start', start), router.on('finish', finish)];

onBeforeUnmount(() => {
    clearTimeout(showTimer);
    clearTimeout(hideTimer);
    stopListening.forEach((stop) => stop());
});
</script>

<template>
    <div
        v-if="visible"
        role="progressbar"
        :aria-label="t('ui.shell.pageLoading')"
        class="pointer-events-none fixed inset-x-0 top-0 z-50 h-half"
    >
        <div
            ref="bar"
            class="h-full bg-primary motion-reduce:transition-none"
            :class="progress === 100 ? 'transition-[width] duration-200' : 'transition-[width] duration-[8s] ease-out'"
            :style="{ width: `${progress}%` }"
        />
    </div>
</template>
