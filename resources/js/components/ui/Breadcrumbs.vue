<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { computed } from 'vue';
import { useTrans } from '../../lib/i18n';
import Button from './Button.vue';

export type Breadcrumb = {
    label: string;
    /**
     * Address of the level; a menu section has none and is shown as text.
     */
    url?: string | null;
};

const props = defineProps<{
    /**
     * The path from «Home» to the current page, which is the last item.
     */
    items: Breadcrumb[];
}>();

const { t } = useTrans();

const current = computed<Breadcrumb | undefined>(() => props.items.at(-1));
const levels = computed<Breadcrumb[]>(() => props.items.slice(0, -1));
const middle = computed<Breadcrumb[]>(() => props.items.slice(1, -1));

const linkClass = 'focus-ring rounded-xs text-link underline-offset-2 hover:text-link-hover hover:underline';
</script>

<template>
    <nav v-if="items.length > 1" :aria-label="t('ui.breadcrumbs.label')" class="text-small">
        <!-- Every level from 1280 px. -->
        <ol class="hidden flex-wrap items-center gap-1 lg:flex">
            <li v-for="(item, index) in levels" :key="index" class="flex min-w-0 items-center gap-1">
                <Link v-if="item.url" :href="item.url" :class="linkClass">{{ item.label }}</Link>
                <span v-else class="text-text-muted">{{ item.label }}</span>
                <span aria-hidden="true" class="text-text-muted">/</span>
            </li>
            <li class="min-w-0">
                <span aria-current="page" class="text-text">{{ current?.label }}</span>
            </li>
        </ol>
        <!-- Below 1280 px the middle levels fold into «…». -->
        <ol class="flex flex-wrap items-center gap-1 lg:hidden">
            <li class="flex items-center gap-1">
                <Link v-if="items[0].url" :href="items[0].url" :class="linkClass">{{ items[0].label }}</Link>
                <span v-else class="text-text-muted">{{ items[0].label }}</span>
                <span aria-hidden="true" class="text-text-muted">/</span>
            </li>
            <li v-if="middle.length > 0" class="flex items-center gap-1">
                <DropdownMenuRoot :modal="false">
                    <DropdownMenuTrigger as-child>
                        <Button variant="quiet" size="compact" icon="ellipsis" :label="t('ui.breadcrumbs.more')" />
                    </DropdownMenuTrigger>
                    <DropdownMenuPortal>
                        <DropdownMenuContent
                            align="start"
                            :side-offset="4"
                            class="z-30 min-w-(--layout-menu) rounded-md border border-border bg-surface-raised p-1 shadow-2"
                        >
                            <template v-for="(item, index) in middle" :key="index">
                                <DropdownMenuItem v-if="item.url" as-child>
                                    <Link
                                        :href="item.url"
                                        class="focus-ring-inset flex h-8 items-center rounded-sm px-2 text-label text-text outline-none data-highlighted:bg-surface-hover"
                                    >
                                        {{ item.label }}
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem v-else disabled class="flex h-8 items-center px-2 text-label text-text-muted">{{ item.label }}</DropdownMenuItem>
                            </template>
                        </DropdownMenuContent>
                    </DropdownMenuPortal>
                </DropdownMenuRoot>
                <span aria-hidden="true" class="text-text-muted">/</span>
            </li>
            <li class="min-w-0">
                <span aria-current="page" class="text-text">{{ current?.label }}</span>
            </li>
        </ol>
    </nav>
</template>
