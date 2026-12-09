<script setup lang="ts">
import { icons, type IconName, type IconSize } from './icons';

withDefaults(
    defineProps<{
        name: IconName;
        size?: IconSize;
        /**
         * Accessible name, for an icon that carries meaning on its own; otherwise the icon is hidden from assistive technology.
         */
        label?: string;
    }>(),
    { size: 16, label: undefined },
);
</script>

<template>
    <component
        :is="icons[name]"
        :size="size"
        :stroke-width="1.5"
        absolute-stroke-width
        class="shrink-0"
        :role="label ? 'img' : undefined"
        :aria-label="label"
        :aria-hidden="label ? undefined : 'true'"
        focusable="false"
    />
</template>
