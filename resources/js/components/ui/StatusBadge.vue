<script setup lang="ts">
export type StatusTone = 'gray' | 'blue' | 'cyan' | 'violet' | 'green' | 'yellow' | 'orange' | 'red';

defineProps<{
    tone: StatusTone;
}>();

defineSlots<{
    /**
     * The status name; the tone only helps to find it, the text carries the meaning.
     */
    default: () => unknown;
}>();

const tones: Record<StatusTone, string> = {
    gray: 'bg-status-tone-gray-bg text-status-tone-gray-fg',
    blue: 'bg-status-tone-blue-bg text-status-tone-blue-fg',
    cyan: 'bg-status-tone-cyan-bg text-status-tone-cyan-fg',
    violet: 'bg-status-tone-violet-bg text-status-tone-violet-fg',
    green: 'bg-status-tone-green-bg text-status-tone-green-fg',
    yellow: 'bg-status-tone-yellow-bg text-status-tone-yellow-fg',
    orange: 'bg-status-tone-orange-bg text-status-tone-orange-fg',
    red: 'bg-status-tone-red-bg text-status-tone-red-fg',
};
</script>

<template>
    <span class="inline-flex h-5 max-w-full items-center rounded-sm px-2 text-caption whitespace-nowrap" :class="tones[tone]">
        <span class="truncate"><slot /></span>
    </span>
</template>
