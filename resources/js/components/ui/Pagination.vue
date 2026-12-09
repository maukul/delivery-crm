<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { formatNumber } from '../../lib/format';
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';

const props = defineProps<{
    page: number;
    perPage: number;
    total: number;
}>();

const emit = defineEmits<{ change: [page: number] }>();

const { t, locale } = useTrans();

const nav = useTemplateRef<HTMLElement>('nav');
/**
 * The button pressed and the page it asked for; focus returns to it only when that page arrives,
 * so a search or filter that returns to page 1 never pulls focus out of its field.
 */
const pending = ref<{ control: 'prev' | 'next'; page: number } | null>(null);

const lastPage = computed<number>(() => Math.max(1, Math.ceil(props.total / props.perPage)));
const isFirst = computed<boolean>(() => props.page <= 1);
const isLast = computed<boolean>(() => props.page >= lastPage.value);

const from = computed<number>(() => (props.total === 0 ? 0 : (props.page - 1) * props.perPage + 1));
const to = computed<number>(() => Math.min(props.page * props.perPage, props.total));

function number(value: number): string {
    return formatNumber(value, locale.value);
}

function go(control: 'prev' | 'next'): void {
    if ((control === 'prev' && isFirst.value) || (control === 'next' && isLast.value)) {
        return;
    }

    const page = control === 'prev' ? props.page - 1 : props.page + 1;

    pending.value = { control, page };
    emit('change', page);
}

/**
 * Keep focus on the pressed button after the new page arrives, even if the list was drawn anew.
 */
watch(
    () => props.page,
    async (page) => {
        const requested = pending.value;

        pending.value = null;

        if (requested === null || requested.page !== page) {
            return;
        }

        await nextTick();

        if (!nav.value?.contains(document.activeElement)) {
            nav.value?.querySelector<HTMLElement>(`[data-control="${requested.control}"]`)?.focus();
        }
    },
);
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 text-body text-text-muted">
        <p class="tabular-nums">
            <template v-if="lastPage > 1">{{ t('ui.pagination.range', { from: number(from), to: number(to), total: number(total) }) }}</template>
            <template v-else>{{ t('ui.pagination.total', { total: number(total) }) }}</template>
        </p>
        <nav v-if="lastPage > 1" ref="nav" :aria-label="t('ui.pagination.label')" class="flex items-center gap-2">
            <Button
                size="compact"
                icon="chevron-left"
                data-control="prev"
                :aria-disabled="isFirst ? 'true' : undefined"
                @click="go('prev')"
            >
                {{ t('ui.pagination.previous') }}
            </Button>
            <span aria-live="polite" class="px-1 text-text tabular-nums">
                {{ t('ui.pagination.page', { page: number(page), pages: number(lastPage) }) }}
            </span>
            <Button
                size="compact"
                icon="chevron-right"
                data-control="next"
                icon-end
                :aria-disabled="isLast ? 'true' : undefined"
                @click="go('next')"
            >
                {{ t('ui.pagination.next') }}
            </Button>
        </nav>
    </div>
</template>
