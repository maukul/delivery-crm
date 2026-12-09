<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { SharedProps } from '../../types';
import Breadcrumbs, { type Breadcrumb } from '../ui/Breadcrumbs.vue';
import PageHeader, { type PageAction } from '../ui/PageHeader.vue';

const props = withDefaults(
    defineProps<{
        title: string;
        /**
         * Levels of a page nested in a menu item, such as the trash or an edit form, after the item.
         */
        breadcrumbs?: Breadcrumb[];
        primaryAction?: PageAction;
        actions?: PageAction[];
    }>(),
    { breadcrumbs: () => [], primaryAction: undefined, actions: () => [] },
);

const emit = defineEmits<{ action: [key: string] }>();

defineSlots<{
    /**
     * The content of the page.
     */
    default?: () => unknown;
    /**
     * A status badge next to the title.
     */
    badge?: () => unknown;
}>();

const page = usePage<SharedProps>();

const tabTitle = computed(() => `${props.title} — ${page.props.app.name}`);

/**
 * The menu path from the server, then the levels of the page. A page outside the
 * menu and without levels of its own ends the path with its title.
 */
const path = computed<Breadcrumb[]>(() => {
    const fromMenu = page.props.breadcrumbs;

    if (props.breadcrumbs.length > 0) {
        return [...fromMenu, ...props.breadcrumbs];
    }

    const currentPath = new URL(page.url, window.location.origin).pathname;

    return fromMenu.length === 0 || fromMenu.at(-1)?.url === currentPath ? fromMenu : [...fromMenu, { label: props.title }];
});
</script>

<template>
    <Head :title="tabTitle" />
    <Breadcrumbs :items="path" />
    <PageHeader :title="title" :primary-action="primaryAction" :actions="actions" @action="(key) => emit('action', key)">
        <template v-if="$slots.badge" #badge>
            <slot name="badge" />
        </template>
    </PageHeader>
    <slot />
</template>
