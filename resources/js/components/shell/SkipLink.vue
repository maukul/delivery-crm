<script setup lang="ts">
import { useTrans } from '../../lib/i18n';

const props = withDefaults(
    defineProps<{
        /**
         * Id of the region that receives focus.
         */
        target?: string;
    }>(),
    { target: 'content' },
);

const { t } = useTrans();

function skip(event: MouseEvent): void {
    const region = document.getElementById(props.target);

    if (region) {
        event.preventDefault();
        region.focus();
    }
}
</script>

<template>
    <a
        :href="`#${props.target}`"
        class="focus-ring sr-only z-50 rounded-sm bg-surface px-3 py-2 text-label text-link shadow-3 focus:not-sr-only focus:absolute focus:top-2 focus:left-2"
        @click="skip"
    >
        {{ t('ui.shell.skipToContent') }}
    </a>
</template>
