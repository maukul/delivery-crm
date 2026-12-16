<script setup lang="ts">
import { useTrans } from '../../lib/i18n';
import Formatted from './Formatted.vue';

export type HistoryEventName = 'created' | 'updated' | 'deleted' | 'restored' | 'force-deleted';

export type HistoryChange = {
    field: string;
    old: string | null;
    new: string | null;
};

/**
 * One entry of the change log as the server prepares it: the author is a name or «system».
 */
export type HistoryEvent = {
    id: number;
    event: HistoryEventName;
    at: string;
    author: string;
    changes: HistoryChange[];
};

defineProps<{
    /**
     * Newest first.
     */
    events: HistoryEvent[];
}>();

const { t } = useTrans();
</script>

<template>
    <p v-if="events.length === 0" class="text-body text-text-muted">{{ t('ui.history.none') }}</p>
    <ol v-else class="flex flex-col divide-y divide-border">
        <li v-for="entry in events" :key="entry.id" class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0">
            <p class="flex flex-wrap items-baseline gap-x-2 text-body text-text">
                <span class="text-label">{{ t(`ui.history.events.${entry.event}`) }}</span>
                <span class="text-text-muted">{{ entry.author }}</span>
                <Formatted kind="datetime" :value="entry.at" class="text-caption text-text-muted" />
            </p>
            <dl v-if="entry.changes.length > 0" class="grid grid-cols-1 gap-x-4 gap-y-1 text-body md:grid-cols-[auto_minmax(0,1fr)]">
                <template v-for="change in entry.changes" :key="change.field">
                    <dt class="text-text-muted">{{ change.field }}</dt>
                    <dd class="min-w-0 break-words text-text">
                        <template v-if="change.old !== null">
                            <span class="text-text-muted">{{ change.old }}</span>
                            <span aria-hidden="true" class="px-1 text-text-muted">→</span>
                            <span class="sr-only">{{ t('ui.history.became') }}</span>
                        </template>
                        <span v-if="change.new !== null">{{ change.new }}</span>
                        <span v-else class="text-text-muted">{{ t('ui.history.emptyValue') }}</span>
                    </dd>
                </template>
            </dl>
        </li>
    </ol>
</template>
