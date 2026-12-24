<script setup lang="ts">
import { ComboboxAnchor, ComboboxContent, ComboboxInput, ComboboxItem, ComboboxPortal, ComboboxRoot, ComboboxViewport } from 'reka-ui';
import { onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import Button from '../ui/Button.vue';
import Icon from '../ui/Icon.vue';
import StatusBadge from '../ui/StatusBadge.vue';
import { controlClasses, useField, useFieldAttributes } from './field';
import { clearOnConstraintChange, createLookup, type LookupConstraints, type LookupFetcher, type LookupItem, type LookupValue } from './lookup';

/**
 * How close to the end of the list, in pixels, the next page starts to load.
 */
const LOAD_MORE_THRESHOLD_PX = 48;

const props = withDefaults(
    defineProps<{
        /**
         * The address of the suggestions, answering `{items: [{id, label}], hasMore}`.
         */
        endpoint: string;
        /**
         * Parents that narrow the suggestions, by query parameter; a change clears the value.
         */
        constraints?: LookupConstraints;
        /**
         * Shorter terms only show a hint; zero offers the first records at once, and a click opens the list.
         */
        minLength?: number;
        disabled?: boolean;
        placeholder?: string;
        /**
         * Answers instead of the server, for stories.
         */
        fetcher?: LookupFetcher;
        /**
         * Open the list at once, for stories.
         */
        defaultOpen?: boolean;
    }>(),
    { constraints: () => ({}), minLength: 2, disabled: false, placeholder: undefined, fetcher: undefined, defaultOpen: false },
);

const selected = defineModel<LookupValue | null>({ default: null });

defineSlots<{
    /**
     * An action under «nothing found», such as adding the missing record. The down arrow moves to it,
     * the up arrow and Esc back to the field, and Tab on from the field.
     */
    'empty-action'?: (props: { term: string }) => unknown;
}>();

const { t } = useTrans();

const fieldAttributes = useFieldAttributes(useField());

const lookup = createLookup({
    endpoint: props.endpoint,
    constraints: () => props.constraints,
    minLength: props.minLength,
    fetcher: props.fetcher,
});
const { status, items, loadingMore } = lookup;

const open = ref(props.defaultOpen);
const term = ref('');

clearOnConstraintChange(() => props.constraints, selected);

watch(
    open,
    (isOpen) => {
        if (isOpen) {
            lookup.search(term.value);
        } else {
            lookup.cancel();
            term.value = '';
        }
    },
    { immediate: true },
);

/**
 * Search only while the list is open. The input also reports the label it shows again after a choice
 * or on leaving the field; that is no search, and a stray request could take the one-time messages
 * of a save that runs at the same moment. Opening the list searches the term it has.
 */
function type(value: string): void {
    term.value = value;

    if (open.value) {
        lookup.search(value);
    }
}

function scroll(event: Event): void {
    const viewport = event.target as HTMLElement;

    if (viewport.scrollHeight - viewport.scrollTop - viewport.clientHeight < LOAD_MORE_THRESHOLD_PX) {
        lookup.loadMore();
    }
}

const emptyAction = useTemplateRef<HTMLElement>('emptyAction');

/**
 * With nothing to choose from, the down arrow goes to the action under «nothing found»: the list is
 * drawn at the end of the page, out of the tab order of the field.
 */
function focusEmptyAction(): void {
    emptyAction.value?.querySelector<HTMLElement>('button')?.focus();
}

/**
 * Return to the field after Esc, and before the action runs: a dialog it opens then takes focus from
 * the field, which closes the list, and gives it back on closing.
 */
function focusInput(): void {
    document.getElementById(String(fieldAttributes.value.id))?.focus();
}

function leaveEmptyAction(event: KeyboardEvent): void {
    // Tab itself then moves on from the field; Shift+Tab stops at it.
    if (event.key !== 'Tab' || event.shiftKey) {
        event.preventDefault();
    }

    focusInput();
}

function clear(): void {
    selected.value = null;
}

function displayValue(value: LookupItem | null): string {
    return value?.label ?? '';
}

onBeforeUnmount(() => lookup.cancel());
</script>

<template>
    <ComboboxRoot v-model="selected" v-model:open="open" by="id" ignore-filter :open-on-click="minLength === 0" :disabled="disabled" :reset-search-term-on-select="true" :reset-search-term-on-blur="true">
        <ComboboxAnchor class="flex w-full items-center gap-2">
            <div class="relative min-w-0 flex-1">
                <Icon name="search" class="pointer-events-none absolute top-1/2 left-2 -translate-y-1/2 text-text-muted" />
                <ComboboxInput
                    v-bind="fieldAttributes"
                    :display-value="displayValue"
                    :placeholder="placeholder ?? t('ui.lookup.placeholder')"
                    autocomplete="off"
                    data-lookup-field
                    class="h-8 ps-8 pe-8"
                    :class="controlClasses"
                    @update:model-value="type"
                    @keydown.down="focusEmptyAction"
                />
                <Button
                    v-if="selected && !disabled"
                    variant="quiet"
                    size="compact"
                    icon="x"
                    :label="t('ui.lookup.clear')"
                    class="absolute top-1/2 right-1 -translate-y-1/2"
                    @click="clear"
                />
            </div>
            <StatusBadge v-if="selected?.trashed" tone="gray" data-lookup-trashed>{{ t('ui.lookup.trashed') }}</StatusBadge>
        </ComboboxAnchor>
        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                :side-offset="4"
                class="z-30 w-(--reka-combobox-trigger-width) overflow-hidden rounded-md border border-border bg-surface-raised p-1 shadow-2"
            >
                <ComboboxViewport class="max-h-72 overflow-y-auto" @scroll="scroll">
                    <ComboboxItem
                        v-for="item in items"
                        :key="item.id"
                        :value="item"
                        class="focus-ring-inset flex min-h-8 cursor-default items-center gap-2 rounded-sm px-2 py-1 text-body text-text outline-none select-none data-highlighted:bg-surface-hover"
                    >
                        <span class="flex-1 break-words">{{ item.label }}</span>
                        <Icon v-if="selected?.id === item.id" name="check" class="text-primary" />
                    </ComboboxItem>
                </ComboboxViewport>
                <div role="status" class="text-small text-text-muted empty:hidden">
                    <p v-if="status === 'short'" class="px-2 py-1-half">{{ t('ui.lookup.typeMore', { count: minLength }) }}</p>
                    <p v-else-if="status === 'loading' || loadingMore" class="flex items-center gap-2 px-2 py-1-half">
                        <Icon name="loader-circle" class="motion-safe:animate-spin" />{{ t('ui.common.loading') }}
                    </p>
                    <div v-else-if="status === 'empty'" class="flex flex-col items-start gap-1 px-2 py-1-half">
                        <p>{{ t('ui.lookup.empty') }}</p>
                        <div v-if="$slots['empty-action']" ref="emptyAction" @click.capture="focusInput" @keydown.esc="focusInput" @keydown.up.tab="leaveEmptyAction">
                            <slot name="empty-action" :term="term.trim()" />
                        </div>
                    </div>
                    <p v-else-if="status === 'error'" class="flex flex-wrap items-center gap-2 px-2 py-1-half text-error-text">
                        <Icon name="circle-alert" />{{ t('ui.lookup.error') }}
                        <Button variant="secondary" size="compact" @click="lookup.retry()">{{ t('ui.lookup.retry') }}</Button>
                    </p>
                </div>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
