<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';
import Icon from './Icon.vue';

/**
 * The search runs this long after the last change, or right away on Enter.
 */
const SEARCH_DELAY_MS = 300;

withDefaults(
    defineProps<{
        /**
         * Accessible name; «Search by name» by default.
         */
        label?: string;
    }>(),
    { label: undefined },
);

const query = defineModel<string>({ default: '' });

const emit = defineEmits<{
    /**
     * The query to search for, after the pause or on Enter.
     */
    search: [query: string];
}>();

const { t } = useTrans();

let lastSearched = query.value;
let typed = query.value;
let timer: ReturnType<typeof setTimeout> | undefined;

function searchNow(): void {
    clearTimeout(timer);

    if (query.value !== lastSearched) {
        lastSearched = query.value;
        emit('search', query.value);
    }
}

function input(event: Event): void {
    typed = (event.target as HTMLInputElement).value;
    query.value = typed;

    clearTimeout(timer);
    timer = setTimeout(searchNow, SEARCH_DELAY_MS);
}

function clear(): void {
    typed = '';
    query.value = '';
    searchNow();
}

/**
 * A query set from outside, such as after «Reset» or «Back», is already the searched one.
 */
watch(query, (value) => {
    if (value !== typed) {
        clearTimeout(timer);
        typed = value;
        lastSearched = value;
    }
});

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div class="relative w-full max-w-(--layout-field)">
        <Icon name="search" class="pointer-events-none absolute top-1/2 left-2 -translate-y-1/2 text-text-muted" />
        <input
            :value="query"
            type="search"
            data-search-field
            :aria-label="label ?? t('ui.search.label')"
            autocomplete="off"
            class="focus-ring h-8 w-full appearance-none rounded-sm border border-border-field bg-surface ps-8 pe-8 text-body text-text placeholder:text-text-muted [&::-webkit-search-cancel-button]:hidden"
            @input="input"
            @keydown.enter.prevent="searchNow"
        />
        <Button
            v-if="query !== ''"
            variant="quiet"
            size="compact"
            icon="x"
            :label="t('ui.search.clear')"
            class="absolute top-1/2 right-1 -translate-y-1/2"
            @click="clear"
        />
    </div>
</template>
