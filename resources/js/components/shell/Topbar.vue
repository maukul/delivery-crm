<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { SharedProps } from '../../types';

defineSlots<{
    /**
     * Controls before the product name, such as the menu button.
     */
    start?: () => unknown;
    /**
     * Controls after the product name, such as the language and theme switchers.
     */
    end?: () => unknown;
}>();

const page = usePage<SharedProps>();
</script>

<template>
    <header class="flex h-(--layout-topbar) items-center gap-2 border-b border-border bg-surface pr-3 pl-2">
        <slot name="start" />
        <span class="mr-auto truncate text-section-title text-text">{{ page.props.app.name }}</span>
        <slot name="end" />
    </header>
</template>
