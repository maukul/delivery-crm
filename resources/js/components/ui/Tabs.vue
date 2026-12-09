<script setup lang="ts">
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { useTrans } from '../../lib/i18n';
import Icon from './Icon.vue';

export type TabItem = {
    value: string;
    label: string;
    /**
     * The section has validation errors: marked with an icon and a text for screen readers, not by colour alone.
     */
    error?: boolean;
    disabled?: boolean;
};

withDefaults(
    defineProps<{
        tabs: TabItem[];
        /**
         * Accessible name of the tab list.
         */
        label?: string;
        /**
         * Put the panel itself in the tab order; turn off when the panel starts with a field, so Tab goes straight to it.
         */
        panelFocusable?: boolean;
    }>(),
    { label: undefined, panelFocusable: true },
);

const active = defineModel<string>({ required: true });

defineSlots<{
    /**
     * Extra marks next to a tab label, such as a required or filled mark.
     */
    marks?: (props: { tab: TabItem }) => unknown;
    panel?: (props: { tab: TabItem }) => unknown;
}>();

const { t } = useTrans();
</script>

<template>
    <TabsRoot v-model="active" activation-mode="automatic">
        <TabsList :aria-label="label" class="flex overflow-x-auto border-b border-border">
            <TabsTrigger
                v-for="tab in tabs"
                :key="tab.value"
                :value="tab.value"
                :disabled="tab.disabled"
                class="focus-ring-inset -mb-px flex h-8 shrink-0 items-center gap-1 border-b-(length:--border-strong) border-transparent px-3 text-label whitespace-nowrap text-text-muted hover:text-text active:bg-surface-active data-disabled:cursor-not-allowed data-disabled:text-text-disabled data-[state=active]:border-primary data-[state=active]:text-text"
            >
                <span>{{ tab.label }}</span>
                <slot name="marks" :tab="tab" />
                <template v-if="tab.error">
                    <Icon name="circle-alert" class="text-error-text" />
                    <span class="sr-only">{{ t('ui.tabs.hasErrors') }}</span>
                </template>
            </TabsTrigger>
        </TabsList>
        <TabsContent
            v-for="tab in tabs"
            :key="tab.value"
            :value="tab.value"
            :tabindex="panelFocusable ? undefined : -1"
            class="focus-ring pt-4"
        >
            <slot name="panel" :tab="tab" />
        </TabsContent>
    </TabsRoot>
</template>
