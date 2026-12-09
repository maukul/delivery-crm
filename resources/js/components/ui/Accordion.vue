<script setup lang="ts">
import { AccordionContent, AccordionHeader, AccordionItem, AccordionRoot, AccordionTrigger } from 'reka-ui';
import Icon from './Icon.vue';

export type AccordionSection = {
    value: string;
    title: string;
    disabled?: boolean;
};

defineProps<{
    sections: AccordionSection[];
}>();

/**
 * Open sections; several can be open at once.
 */
const open = defineModel<string[]>({ default: () => [] });

defineSlots<{
    section?: (props: { section: AccordionSection }) => unknown;
}>();
</script>

<template>
    <AccordionRoot v-model="open" type="multiple" class="divide-y divide-border overflow-hidden rounded-md border border-border bg-surface">
        <AccordionItem v-for="section in sections" :key="section.value" :value="section.value" :disabled="section.disabled">
            <AccordionHeader as="h3">
                <AccordionTrigger
                    class="group focus-ring-inset flex min-h-10 w-full items-center justify-between gap-2 px-4 text-left text-label text-text hover:bg-surface-hover active:bg-surface-active data-disabled:cursor-not-allowed data-disabled:bg-transparent data-disabled:text-text-disabled"
                >
                    <span>{{ section.title }}</span>
                    <Icon name="chevron-down" class="transition-transform group-data-[state=open]:rotate-180 motion-reduce:transition-none" />
                </AccordionTrigger>
            </AccordionHeader>
            <AccordionContent class="px-4 pb-4 text-body text-text">
                <slot name="section" :section="section" />
            </AccordionContent>
        </AccordionItem>
    </AccordionRoot>
</template>
